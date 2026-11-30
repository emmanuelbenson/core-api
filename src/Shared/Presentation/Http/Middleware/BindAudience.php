<?php

declare(strict_types=1);

namespace Alta\Shared\Presentation\Http\Middleware;

use Alta\Shared\Infrastructure\Persistence\DatabaseRoleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware `audience:{public|vendor|admin|webhooks}`: picks the DB role.
 * TODO(identity): validate token aud/ctx here and set the Actor on ActorContext.
 */
final class BindAudience
{
    public function __construct(private readonly DatabaseRoleManager $roles) {}

    public function handle(Request $request, Closure $next, string $audience): Response
    {
        $this->roles->use($audience);
        $request->attributes->set('audience', $audience);

        try {
            return $next($request);
        } finally {
            $this->roles->reset();
        }
    }
}
