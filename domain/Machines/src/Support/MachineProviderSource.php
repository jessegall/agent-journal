<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Drivers\Accounts\Contracts\ProviderSource;
use Domain\Machines\Models\Machine;
use Override;

/**
 * The drivers the machines a user connected report to have.
 */
final readonly class MachineProviderSource implements ProviderSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function providerKeysOf(string $userId): array
    {
        return Machine::query()->forActorId($userId)->get()
            ->flatMap(static fn (Machine $machine): array => $machine->drivers)
            ->unique()
            ->values()
            ->all();
    }
}
