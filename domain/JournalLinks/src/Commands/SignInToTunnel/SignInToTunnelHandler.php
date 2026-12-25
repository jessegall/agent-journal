<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignInToTunnel;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Generator;

#[Handles(SignInToTunnelCommand::class)]
final readonly class SignInToTunnelHandler extends CommandHandler
{
    public function __construct(private TunnelKeySafe $keys) {}

    /**
     * Keeps the sign-in, and erases the key that was there before.
     *
     * @param  SignInToTunnelCommand  $command
     * @param  Actor  $actor
     * @return Generator<mixed, EraseLinkKey, mixed, JournalTunnel>
     */
    public function handle(SignInToTunnelCommand $command, Actor $actor): Generator
    {
        $tunnel = JournalTunnel::of($command->provider);
        $replaced = $tunnel->key_reference;
        $sealed = $this->keys->seal($tunnel, $command->signIn->key);

        $tunnel->signIn($actor, $sealed, $command->signIn);

        foreach ($replaced as $reference) {
            yield new EraseLinkKey($reference);
        }

        return $tunnel;
    }
}
