<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChooseTunnel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\AddressFingerprint;
use Domain\JournalLinks\Support\SharedChatCloser;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Generator;

#[Handles(ChooseTunnelCommand::class)]
final readonly class ChooseTunnelHandler extends CommandHandler
{
    public function __construct(
        private TunnelFinder $services,
        private SharedChatCloser $chats,
        private AddressFingerprint $asked,
    ) {}

    /**
     * Closes the tunnel of another service, with the chats that know its address, and chooses the one of this service.
     *
     * @param  ChooseTunnelCommand  $command
     * @return Generator<mixed, EraseLinkKey, mixed, JournalTunnel>
     */
    public function handle(ChooseTunnelCommand $command): Generator
    {
        $service = $this->services->get($command->provider);

        $this->asked->requireStill($command->seen);

        foreach (JournalTunnel::query()->chosen()->get() as $chosen) {
            if ($chosen->provider === $service->key()) {
                continue;
            }

            $chosen->stopBeingChosen();

            if ($chosen->hasAddress()) {
                yield from $this->chats->closeAll();
            }
        }

        $tunnel = JournalTunnel::of($service->key());

        $tunnel->choose();

        return $tunnel;
    }
}
