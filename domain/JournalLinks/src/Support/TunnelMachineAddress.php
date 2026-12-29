<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\Machines\Contracts\MachineAddressSource;
use Domain\Machines\MachinesDomain;
use Override;

/**
 * Gives connected machines the origin of an open tunnel.
 */
#[RequiresOptionalDomain(MachinesDomain::class)]
final readonly class TunnelMachineAddress implements MachineAddressSource
{
    public function __construct(private MachineTunnel $machines) {}

    #[Override]
    public function address(): Option
    {
        if (! $this->machines->isOn()) {
            return new None();
        }

        return JournalTunnel::query()->turnedOn()->option()
            ->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->openAddress())
            ->filter(str_starts_with(?, 'https://'));
    }
}
