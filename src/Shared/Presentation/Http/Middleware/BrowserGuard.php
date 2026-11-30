<?php

declare(strict_types=1);

namespace Alta\Shared\Presentation\Http\Middleware;

use Alta\Shared\Kernel\Exception\DomainError;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** CSRF layers 2-5 from SDD 6.4 (SameSite=Strict is a cookie attribute, set by Identity). Non-GET only. */
final class BrowserGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $origin = $request->headers->get('Origin');
        if ($origin === null || ! in_array($origin, (array) config('cors.allowed_origins'), true)) {
            throw new DomainError('ORIGIN_NOT_ALLOWED', 'Request origin is not allowed.', 403);
        }

        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null && ! in_array($site, ['same-origin', 'same-site'], true)) {
            throw new DomainError('FETCH_SITE_NOT_ALLOWED', 'Cross-site requests are not allowed.', 403);
        }

        if (! $request->headers->has((string) config('alta.client_header'))) {
            throw new DomainError('CLIENT_HEADER_REQUIRED', 'Missing client header.', 403);
        }

        if ($request->getContent() !== '' && ! $request->isJson()) {
            throw new DomainError('JSON_REQUIRED', 'Content-Type must be application/json.', 415);
        }

        return $next($request);
    }
}
