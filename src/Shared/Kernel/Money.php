<?php

declare(strict_types=1);

namespace Alta\Shared\Kernel;

use InvalidArgumentException;

/** Integer minor units + currency. No floats anywhere (FR-MONEY-001). */
final readonly class Money
{
    private function __construct(public int $amountMinor, public CurrencyCode $currency) {}

    public static function of(int $amountMinor, CurrencyCode|string $currency): self
    {
        return new self($amountMinor, $currency instanceof CurrencyCode ? $currency : CurrencyCode::of($currency));
    }

    public static function zero(CurrencyCode|string $currency): self
    {
        return self::of(0, $currency);
    }

    public function add(self $o): self
    {
        $this->assertSame($o);

        return new self($this->amountMinor + $o->amountMinor, $this->currency);
    }

    public function subtract(self $o): self
    {
        $this->assertSame($o);

        return new self($this->amountMinor - $o->amountMinor, $this->currency);
    }

    public function isNegative(): bool
    {
        return $this->amountMinor < 0;
    }

    public function isZero(): bool
    {
        return $this->amountMinor === 0;
    }

    public function equals(self $o): bool
    {
        return $this->amountMinor === $o->amountMinor && $this->currency->equals($o->currency);
    }

    /**
     * Largest-remainder allocation: parts always sum to the whole (FR-PROMO-004, FR-RET-009).
     *
     * @param  non-empty-list<int>  $ratios  non-negative weights
     * @return list<self>
     */
    public function allocate(array $ratios): array
    {
        $total = array_sum($ratios);
        if ($ratios === [] || $total <= 0 || min($ratios) < 0) {
            throw new InvalidArgumentException('Ratios must be non-empty, non-negative, with a positive sum.');
        }

        // bcmath avoids int64 overflow on amount * ratio.
        $sign = $this->amountMinor < 0 ? -1 : 1;
        $abs = (string) abs($this->amountMinor);
        $t = (string) $total;
        $shares = [];
        $rema = [];
        $assigned = 0;
        foreach ($ratios as $i => $r) {
            $product = bcmul($abs, (string) $r, 0);
            $shares[$i] = (int) bcdiv($product, $t, 0);
            $rema[$i] = (int) bcmod($product, $t);
            $assigned += $shares[$i];
        }
        $left = abs($this->amountMinor) - $assigned;
        $order = array_keys($ratios);
        usort($order, static fn (int $a, int $b): int => [$rema[$b], $a] <=> [$rema[$a], $b]);
        foreach (array_slice($order, 0, $left) as $i) {
            $shares[$i]++;
        }

        return array_map(fn (int $s): self => new self($sign * $s, $this->currency), array_values($shares));
    }

    private function assertSame(self $o): void
    {
        if (! $this->currency->equals($o->currency)) {
            throw new InvalidArgumentException('Currency mismatch.');
        }
    }
}
