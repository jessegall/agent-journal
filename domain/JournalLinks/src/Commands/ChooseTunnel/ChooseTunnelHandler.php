<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChooseTunnel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(ChooseTunnelCommand::class)]
final readonly class ChooseTunnelHandler extends CommandHandler
{
    /**
     * Closes the tunnel of another service and chooses the one of this service.
     */
    public function handle(TunnelProvider $provider): JournalTunnel
    {
        foreach (JournalTunnel::query()->chosen()->get() as $chosen) {
            if ($chosen->provider->isNot($provider)) {
                $chosen->close();
            }
        }

        $tunnel = JournalTunnel::of($provider);

        $tunnel->choose();

        return $tunnel;
    }
}
