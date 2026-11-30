<?php

declare(strict_types=1);

namespace Alta\Shared\Presentation\Http;

use Alta\Shared\Infrastructure\Observability\CorrelationContext;
use Alta\Shared\Kernel\Exception\DomainError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Error envelope: { error: { code, message, details, correlation_id } } (FR-API-001). Never leaks internals. */
final class ApiExceptions
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(static fn (): bool => true);
        $exceptions->dontReport([DomainError::class]);
        $exceptions->render(static fn (Throwable $e, Request $r): ?JsonResponse => $e instanceof HttpResponseException ? null : self::render($e));
    }

    private static function render(Throwable $e): JsonResponse
    {
        [$status, $code, $message, $details] = match (true) {
            $e instanceof DomainError => [$e->httpStatus, $e->errorCode, $e->getMessage(), $e->details],
            $e instanceof ValidationException => [422, 'VALIDATION_FAILED', 'The given data was invalid.', self::fields($e)],
            $e instanceof AuthenticationException => [401, 'UNAUTHENTICATED', 'Authentication required.', []],
            $e instanceof AuthorizationException => [403, 'FORBIDDEN', 'You are not allowed to do this.', []],
            $e instanceof ModelNotFoundException => [404, 'NOT_FOUND', 'Resource not found.', []],
            $e instanceof HttpExceptionInterface => self::http($e),
            default => [500, 'INTERNAL_ERROR', 'Something went wrong.', []],
        };

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return response()->json(['error' => [
            'code' => $code,
            'message' => $message,
            'details' => $details,
            'correlation_id' => (string) app(CorrelationContext::class)->get(),
        ]], $status, $headers);
    }

    /** @return array{int, string, string, list<array<string, mixed>>} */
    private static function http(HttpExceptionInterface $e): array
    {
        $s = $e->getStatusCode();
        $code = match ($s) {
            401 => 'UNAUTHENTICATED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND', 405 => 'METHOD_NOT_ALLOWED',
            412 => 'CONFLICT_VERSION', 419 => 'CSRF_MISMATCH', 422 => 'UNPROCESSABLE', 429 => 'RATE_LIMITED',
            default => 'HTTP_ERROR',
        };

        return [$s, $code, $s >= 500 ? 'Something went wrong.' : (Response::$statusTexts[$s] ?? 'Request failed.'), []];
    }

    /** @return list<array{field: string, code: string}> */
    private static function fields(ValidationException $e): array
    {
        $out = [];
        foreach ($e->validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $out[] = ['field' => (string) $field, 'code' => strtoupper((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $rule))];
            }
        }

        return $out;
    }
}
