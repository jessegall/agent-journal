<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\UpdateTunnelAccess\UpdateTunnelAccessCommand;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Seeds tunnels that are chosen, with a key in the secret storage of the test.
 */
trait SeedsJournalTunnels
{
    /**
     * A chosen tunnel of the service that has everything it is opened with.
     */
    protected function chosenTunnel(TunnelProvider $provider, string $key = 'key-of-the-test'): JournalTunnel
    {
        $server = Option::when($provider->needsServer(), 'tunler.example');
        $access = UpdateTunnelAccessData::new($server, new Some($key));

        $this->dispatch(new UpdateTunnelAccessCommand($provider, $access));
        $this->dispatch(new ChooseTunnelCommand($provider));

        return JournalTunnel::of($provider);
    }
}
