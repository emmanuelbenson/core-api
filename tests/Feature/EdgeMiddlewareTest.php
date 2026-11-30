<?php

declare(strict_types=1);

namespace Tests\Feature;

use Alta\Shared\Application\Idempotency\IdempotencyResult;
use Alta\Shared\Application\Idempotency\IdempotencyState;
use Alta\Shared\Application\Ports\ActorContext;
use Alta\Shared\Application\Ports\IdempotencyStore;
use Alta\Shared\Kernel\Actor;
use Alta\Shared\Kernel\ActorType;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class EdgeMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cors.allowed_origins' => ['https://app.test']]);
        Route::middleware(['api', 'browser.guard'])->post('t/guard', fn () => ['ok' => true]);
    }

    public function test_non_get_without_origin_is_rejected(): void
    {
        $this->postJson('t/guard', [], ['X-AL-Client' => 'marketplace'])
            ->assertForbidden()->assertJsonPath('error.code', 'ORIGIN_NOT_ALLOWED');
    }

    public function test_cross_site_fetch_is_rejected(): void
    {
        $this->postJson('t/guard', [], ['Origin' => 'https://app.test', 'Sec-Fetch-Site' => 'cross-site', 'X-AL-Client' => 'marketplace'])
            ->assertJsonPath('error.code', 'FETCH_SITE_NOT_ALLOWED');
    }

    public function test_missing_client_header_is_rejected(): void
    {
        $this->postJson('t/guard', [], ['Origin' => 'https://app.test'])
            ->assertJsonPath('error.code', 'CLIENT_HEADER_REQUIRED');
    }

    public function test_valid_request_passes_and_has_security_headers(): void
    {
        $this->postJson('t/guard', [], ['Origin' => 'https://app.test', 'X-AL-Client' => 'marketplace'])
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_idempotency_replay_and_mismatch(): void
    {
        $store = new class implements IdempotencyStore {
            /** @var array<string, array{hash: string, status: int, body: string}> */
            public array $rows = [];

            public function begin(string $actorId, string $operation, string $key, string $payloadHash, int $lockSeconds = 60): IdempotencyResult
            {
                $k = "$actorId|$operation|$key";
                if (! isset($this->rows[$k])) {
                    $this->rows[$k] = ['hash' => $payloadHash, 'status' => 0, 'body' => ''];

                    return new IdempotencyResult(IdempotencyState::New, $k);
                }
                $r = $this->rows[$k];
                if ($r['hash'] !== $payloadHash) {
                    return new IdempotencyResult(IdempotencyState::Mismatch);
                }

                return $r['status'] > 0
                    ? new IdempotencyResult(IdempotencyState::Replay, $k, $r['status'], $r['body'])
                    : new IdempotencyResult(IdempotencyState::InProgress, $k);
            }

            public function complete(string $id, int $status, string $body): void
            {
                $this->rows[$id]['status'] = $status;
                $this->rows[$id]['body'] = $body;
            }

            public function abandon(string $id): void
            {
                unset($this->rows[$id]);
            }
        };
        $this->app->instance(IdempotencyStore::class, $store);
        $this->app->make(ActorContext::class)->set(new Actor(ActorType::Customer, userId: '0197c1a0-7b1e-7c3a-8f55-1a2b3c4d5e6f'));

        $calls = 0;
        Route::middleware(['api', 'idempotent:test.op'])->post('t/idem', function () use (&$calls) {
            $calls++;

            return response()->json(['n' => $calls], 201);
        });
        $h = ['Idempotency-Key' => 'key-12345678'];

        $this->postJson('t/idem', ['a' => 1], $h)->assertCreated();
        $this->postJson('t/idem', ['a' => 1], $h)->assertCreated()->assertHeader('Idempotent-Replayed', 'true');
        $this->assertSame(1, $calls);
        $this->postJson('t/idem', ['a' => 2], $h)->assertStatus(422)->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_REUSED');
        $this->postJson('t/idem', ['a' => 1])->assertStatus(400)->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_REQUIRED');
    }
}
