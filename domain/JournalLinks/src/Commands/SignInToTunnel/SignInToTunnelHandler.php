<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignInToTunnel;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Jobs\EndTunnelSignIn;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\SharedChatCloser;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Generator;

#[Handles(SignInToTunnelCommand::class)]
final readonly class SignInToTunnelHandler extends CommandHandler
{
    public function __construct(
        private TunnelKeySafe $keys,
        private SharedChatCloser $chats,
    ) {}

    /**
     * Keeps the sign-in, and ends the one that was there before. The first tunnel someone signs in to goes on at once.
     *
     * @param  SignInToTunnelCommand  $command
     * @param  Actor  $actor
     * @return Generator<mixed, EndTunnelSignIn|EraseLinkKey, mixed, JournalTunnel>
     */
    public function handle(SignInToTunnelCommand $command, Actor $actor): Generator
    {
        $tunnel = JournalTunnel::of($command->provider);
        $replaced = EndTunnelSignIn::of($tunnel->asResource());
        $sealed = $this->keys->seal($tunnel, $command->signIn->key);

        $tunnel->signIn($actor, $sealed, $command->signIn);

        yield from $this->useUnlessAnotherIs($tunnel);

        yield from $replaced;

        return $tunnel;
    }

    /**
     * Has the journal use the tunnel, unless it uses another one somebody signed in to.
     *
     * @param  JournalTunnel  $tunnel
     * @return Generator<int, EraseLinkKey>
     */
    private function useUnlessAnotherIs(JournalTunnel $tunnel): Generator
    {
        foreach (JournalTunnel::query()->chosen()->whereKeyNot($tunnel->id)->get() as $chosen) {
            if ($chosen->isSignedIn()) {
                return;
            }

            $chosen->stopBeingChosen();

            if ($chosen->hasAddress()) {
                yield from $this->chats->closeAll();
            }
        }

        $tunnel->choose();
    }
}
