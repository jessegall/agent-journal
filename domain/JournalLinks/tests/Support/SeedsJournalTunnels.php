<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * Seeds tunnels that are chosen, with a key in the secret storage of the test.
 */
trait SeedsJournalTunnels
{
    /**
     * A chosen tunnel of the service, signed in to with the key.
     */
    protected function chosenTunnel(string $provider, string $key = 'key-of-the-test'): JournalTunnel
    {
        $signIn = new SignIn($key, new SignInDetails(server: new Some('tunler.example')));

        $this->dispatch(new SignInToTunnelCommand($provider, $signIn));
        $this->dispatch(new ChooseTunnelCommand($provider));

        return JournalTunnel::of($provider);
    }
}
