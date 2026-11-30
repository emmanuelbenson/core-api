<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class HttpBaselineTest extends TestCase
{
    public function test_health_is_ok_and_carries_correlation_id(): void
    {
        $this->getJson('/v1/public/health')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertHeader('X-Correlation-Id');
    }

    public function test_unknown_route_uses_error_envelope(): void
    {
        $this->getJson('/v1/public/nope')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonStructure(['error' => ['code', 'message', 'details', 'correlation_id']]);
    }

    public function test_incoming_uuid_correlation_id_is_echoed(): void
    {
        $id = '0197c1a0-7b1e-7c3a-8f55-1a2b3c4d5e6f';
        $this->getJson('/v1/public/health', ['X-Correlation-Id' => $id])->assertHeader('X-Correlation-Id', $id);
    }
}
