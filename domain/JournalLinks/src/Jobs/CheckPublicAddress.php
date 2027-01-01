<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\JournalLinks\Commands\RecordTunnelReach\RecordTunnelReachCommand;
use Domain\JournalLinks\Data\TunnelReachData;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddressReader;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Opens the public address of an open tunnel and keeps what came back.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class CheckPublicAddress implements BusMessage, ShouldQueue
{
    public function __construct(public string $tunnelId) {}

    /**
     * Looks at the address; nothing for a tunnel that is no longer open.
     *
     * @param  PublicAddressReader  $addresses
     * @param  CommandBus  $commands
     * @return void
     *
     * @throws FileNotFoundException
     */
    public function handle(PublicAddressReader $addresses, CommandBus $commands): void
    {
        $open = JournalTunnel::query()
            ->turnedOn()
            ->option()
            ->filter(fn (JournalTunnel $tunnel): bool => $tunnel->id === $this->tunnelId && $tunnel->isOpen());

        foreach ($open as $tunnel) {
            foreach ($tunnel->printed_address as $address) {
                $data = TunnelReachData::from([
                    'address' => $address,
                    'reach' => $addresses->read($address),
                ]);

                $commands->dispatch(new RecordTunnelReachCommand($tunnel->id, $data));
            }
        }
    }
}
