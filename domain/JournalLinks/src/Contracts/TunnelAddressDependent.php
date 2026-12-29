<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

/**
 * What another domain keeps that only works at the address the tunnel gives.
 */
interface TunnelAddressDependent
{
    /**
     * Ends it, as that address is left.
     */
    public function end(): void;

    /**
     * Holds it until that address is there again.
     */
    public function pause(): void;

    /**
     * How many there are.
     */
    public function count(): int;
}
