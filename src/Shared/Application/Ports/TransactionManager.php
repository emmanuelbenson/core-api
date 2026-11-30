<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Ports;

interface TransactionManager
{
    /**
     * Run in one DB transaction with the current actor's context applied
     * (app.user_id, app.vendor_id, ... as transaction-local settings).
     *
     * @template T
     * @param  callable(): T  $work
     * @return T
     */
    public function run(callable $work): mixed;
}
