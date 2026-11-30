<?php

declare(strict_types=1);

namespace Alta\Shared\Presentation\Http\Middleware;

use Alta\Shared\Infrastructure\Observability\CorrelationContext;
use Alta\Shared\Kernel\CorrelationId;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class AssignCorrelationId
{
    public function __construct(private readonly CorrelationContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $id = CorrelationId::fromHeader($request->header('X-Correlation-Id'));
        $this->context->set($id);
        Log::shareContext(['correlation_id' => (string) $id]);

        $response = $next($request);
        $response->headers->set('X-Correlation-Id', (string) $id);

        return $response;
    }
}
