<?php

declare(strict_types=1);

namespace Alta\Shared\Presentation\Http\Middleware;

use Alta\Shared\Application\Idempotency\IdempotencyState;
use Alta\Shared\Application\Ports\ActorContext;
use Alta\Shared\Application\Ports\IdempotencyStore;
use Alta\Shared\Kernel\Exception\DomainError;
use Alta\Shared\Kernel\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Route middleware `idempotent:{operation}`. Place after `audience` so the actor is resolved. */
final class EnforceIdempotency
{
    public function __construct(private readonly IdempotencyStore $store, private readonly ActorContext $actors) {}

    public function handle(Request $request, Closure $next, string $operation): Response
    {
        $raw = $request->header('Idempotency-Key');
        if ($raw === null) {
            throw new DomainError('IDEMPOTENCY_KEY_REQUIRED', 'An Idempotency-Key header is required.', 400);
        }
        try {
            $key = IdempotencyKey::of($raw);
        } catch (InvalidArgumentException) {
            throw new DomainError('IDEMPOTENCY_KEY_INVALID', 'The Idempotency-Key header is invalid.', 400);
        }

        $actorId = $this->actors->current()->userId
            ?? throw new DomainError('UNAUTHENTICATED', 'Authentication required.', 401);

        $hash = hash('sha256', $request->method().' '.$request->path()."\n".$request->getContent());
        $result = $this->store->begin($actorId, $operation, (string) $key, $hash);

        switch ($result->state) {
            case IdempotencyState::Mismatch:
                throw new DomainError('IDEMPOTENCY_KEY_REUSED', 'This key was already used with a different request.', 422);
            case IdempotencyState::InProgress:
                throw new DomainError('REQUEST_IN_PROGRESS', 'The original request is still being processed.', 409);
            case IdempotencyState::Replay:
                return response($result->body, $result->status, ['Content-Type' => 'application/json', 'Idempotent-Replayed' => 'true']);
            case IdempotencyState::New:
                break;
        }

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $this->store->abandon($result->id);
            throw $e;
        }

        $status = $response->getStatusCode();
        if ($status >= 200 && $status < 300) {
            $this->store->complete($result->id, $status, (string) $response->getContent());
        } else {
            $this->store->abandon($result->id);
        }

        return $response;
    }
}
