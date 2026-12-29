<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Has the program of a tunnel say that it opened.
 */
trait OpensTunnels
{
    /**
     * Opens the tunnel at the address.
     */
    private function openAt(JournalTunnel $tunnel, string $address): void
    {
        $reading = new TunnelReading(TunnelStatus::Open, new Some($address), isAddressKept: true);

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));
    }
}
