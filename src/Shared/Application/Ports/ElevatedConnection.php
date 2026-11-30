<?php

declare(strict_types=1);

namespace Alta\Shared\Application\Ports;

interface ElevatedConnection
{
    /**
     * Run on the system role. Only allowlisted handlers; every use is logged (FR-ACL-012).
     * Caller must have authorised the actor already and scope queries explicitly.
     *
     * @template T
     * @param  callable(): T  $work
     * @return T
     */
    public function run(string $handler, callable $work): mixed;
}
