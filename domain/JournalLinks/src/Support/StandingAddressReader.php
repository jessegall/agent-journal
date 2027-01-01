<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Exceptions\GuestLinkRefused;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Reads the public address of the journal: its own domain first, else the tunnel that serves one.
 */
final readonly class StandingAddressReader
{
    public function __construct(private PublicAddress $own, private InviteAddress $address) {}

    /**
     * The address; none while the journal cannot be reached from outside.
     *
     * @return Option<StandingAddress>
     */
    public function read(): Option
    {
        if ($this->own->isPublic()) {
            return $this->own->host()->map(static fn (string $host): StandingAddress => new StandingAddress(
                $host,
                false,
            ));
        }

        return $this->address->servingTunnel()->flatMap($this->addressOf(...));
    }

    /**
     * The address, for something that cannot be done without one.
     */
    public function required(): StandingAddress
    {
        return $this->read()->getOrThrow(GuestLinkRefused::noAddress());
    }

    /**
     * The address of a tunnel that serves one now.
     *
     * @param  JournalTunnel  $tunnel
     * @return Option<StandingAddress>
     */
    private function addressOf(JournalTunnel $tunnel): Option
    {
        $seenAt = $tunnel->seen_at->map(CarbonImmutable::parse(...));

        return $tunnel->servingAddress()->flatMap(PublicAddress::hostOf(...))
            ->map(static fn (string $host): StandingAddress => new StandingAddress($host, true, $seenAt));
    }
}
