<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignOutOfTunnel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Jobs\EndTunnelSignIn;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Generator;

#[Handles(SignOutOfTunnelCommand::class)]
final readonly class SignOutOfTunnelHandler extends CommandHandler
{
    public function __construct(private TunnelFinder $services) {}

    /**
     * Forgets the sign-in; nothing for a service nobody signed in to.
     *
     * @param  SignOutOfTunnelCommand  $command
     * @return Generator<mixed, EndTunnelSignIn>
     */
    public function handle(SignOutOfTunnelCommand $command): Generator
    {
        $service = $this->services->get($command->provider);

        foreach (JournalTunnel::query()->forProvider($service->key())->option() as $tunnel) {
            $ended = EndTunnelSignIn::of($tunnel->asResource());

            $tunnel->signOut();

            yield from $ended;
        }
    }
}
