<?php

declare(strict_types=1);

namespace Alta\Shared\Presentation\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class HealthController
{
    public function __invoke(): JsonResponse
    {
        DB::select('select 1');

        return response()->json(['data' => ['status' => 'ok'], 'meta' => (object) []]);
    }
}
