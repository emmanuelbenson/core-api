<?php

declare(strict_types=1);

namespace Tests\Unit;

use Alta\Shared\Kernel\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_allocate_sums_to_whole(): void
    {
        $parts = Money::of(10_000, 'NGN')->allocate([1, 1, 1]);
        $this->assertSame([3334, 3333, 3333], array_map(fn (Money $m) => $m->amountMinor, $parts));
        $this->assertSame(10_000, array_sum(array_map(fn (Money $m) => $m->amountMinor, $parts)));
    }

    public function test_currency_mismatch_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::of(1, 'NGN')->add(Money::of(1, 'USD'));
    }
}
