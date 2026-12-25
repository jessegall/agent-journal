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
     * Keeps the sign-in, and erases the key that was there before. The first tunnel someone signs in to goes on at once.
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

        $this->useUnlessAnotherIs($tunnel);

        foreach ($replaced as $reference) {
            yield new EraseLinkKey($reference);
        }

        return $tunnel;
    }

    /**
     * Has the journal use the tunnel, unless it uses another one somebody signed in to.
     */
    private function useUnlessAnotherIs(JournalTunnel $tunnel): void
    {
        foreach (JournalTunnel::query()->chosen()->whereKeyNot($tunnel->id)->get() as $chosen) {
            if ($chosen->isSignedIn()) {
                return;
            }

            $chosen->giveUpPlace();
        }

        $tunnel->choose();
    }
}
