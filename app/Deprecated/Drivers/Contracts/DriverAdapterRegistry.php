<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Contracts;

use App\Deprecated\Drivers\Contracts\DriverAdapter;
/**
 * The adapter that reads and answers the hook calls of each native hook protocol, by the protocol's key.
 *
 * @deprecated
 */
interface DriverAdapterRegistry
{
    /**
     * The adapter that reads the hook protocol, such as claude-code.
     */
    public function for(string $protocol): DriverAdapter;

    /**
     * Whether an adapter reads the hook protocol.
     */
    public function supports(string $protocol): bool;

    /**
     * Every adapter, one for each native hook protocol the journal reads.
     *
     * @return list<DriverAdapter>
     */
    public function all(): array;
}
