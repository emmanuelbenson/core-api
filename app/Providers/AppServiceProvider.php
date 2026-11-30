<?php

declare(strict_types=1);

namespace App\Providers;

use Alta\Shared\Application\Ports\ActorContext;
use Alta\Shared\Application\Ports\DatabaseSessionContext;
use Alta\Shared\Application\Ports\ElevatedConnection;
use Alta\Shared\Application\Ports\IdempotencyStore;
use Alta\Shared\Application\Ports\OutboxWriter;
use Alta\Shared\Application\Ports\TransactionManager;
use Alta\Shared\Infrastructure\Console\ApplySqlCommand;
use Alta\Shared\Infrastructure\Observability\CorrelationContext;
use Alta\Shared\Infrastructure\Persistence\ActorHolder;
use Alta\Shared\Infrastructure\Persistence\AllowlistedElevatedConnection;
use Alta\Shared\Infrastructure\Persistence\DatabaseIdempotencyStore;
use Alta\Shared\Infrastructure\Persistence\DatabaseOutboxWriter;
use Alta\Shared\Infrastructure\Persistence\DatabaseRoleManager;
use Alta\Shared\Infrastructure\Persistence\LaravelTransactionManager;
use Alta\Shared\Infrastructure\Persistence\PostgresSessionContext;
use Alta\Shared\Infrastructure\Time\SystemClock;
use Alta\Shared\Kernel\Clock;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/** Shared-kernel port => adapter bindings. Module ports are bound in each module provider. */
final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Clock::class, SystemClock::class);

        // Request-scoped (reset per request / Octane tick)
        $this->app->scoped(CorrelationContext::class);
        $this->app->scoped(ActorContext::class, ActorHolder::class);
        $this->app->scoped(DatabaseRoleManager::class);

        $this->app->bind(DatabaseSessionContext::class, PostgresSessionContext::class);
        $this->app->bind(TransactionManager::class, LaravelTransactionManager::class);
        $this->app->bind(ElevatedConnection::class, AllowlistedElevatedConnection::class);
        $this->app->bind(OutboxWriter::class, DatabaseOutboxWriter::class);
        $this->app->bind(IdempotencyStore::class, DatabaseIdempotencyStore::class);
    }

    public function boot(): void
    {
        $this->rateLimiters();

        if ($this->app->runningInConsole()) {
            $this->commands([ApplySqlCommand::class]);
        }
    }

    /** SDD 11.4 defaults. Apply with `throttle:<name>` on routes. */
    private function rateLimiters(): void
    {
        $actor = static fn (Request $r): string => app(ActorContext::class)->current()->userId ?? (string) $r->ip();

        RateLimiter::for('search', static fn (Request $r) => Limit::perMinute(60)->by((string) $r->ip()));
        RateLimiter::for('otp-send', static fn (Request $r) => [
            Limit::perMinute(1)->by(hash('sha256', (string) $r->input('destination'))),
            Limit::perMinute(10)->by((string) $r->ip()),
        ]);
        RateLimiter::for('cart-writes', static fn (Request $r) => Limit::perMinute(120)->by((string) ($r->cookie('__Secure-al_cart') ?? $r->ip())));
        RateLimiter::for('coupon', static fn (Request $r) => Limit::perHour(10)->by($actor($r)));
        RateLimiter::for('checkout-confirm', static fn (Request $r) => Limit::perMinute(10)->by($actor($r)));
        RateLimiter::for('booking', static fn (Request $r) => Limit::perMinute(10)->by($actor($r)));
        RateLimiter::for('referral-claim', static fn (Request $r) => Limit::perDay(5)->by((string) ($r->header('X-Device-Id') ?? $r->ip())));
    }
}
