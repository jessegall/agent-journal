<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignInToTunnel;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\JournalLinks\Dto\SealedTunnelKey;
use Domain\JournalLinks\Jobs\EndTunnelSignIn;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\AddressFingerprint;
use Domain\JournalLinks\Support\SharedChatCloser;
use Domain\JournalLinks\Support\TunnelAddressDependents;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Generator;
use Override;

/**
 * @implements StagesData<SignInToTunnelCommand>
 */
#[Handles(SignInToTunnelCommand::class)]
final readonly class SignInToTunnelHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private TunnelKeySafe $keys,
        private SharedChatCloser $chats,
        private StagedSeals $seals,
        private AddressFingerprint $asked,
        private TunnelAddressDependents $dependents,
    ) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  SignInToTunnelCommand  $command
     * @return StagedSeal<SealedTunnelKey>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The key sealed for the tunnel of the provider, or for the one the sign-in is about to add.
     *
     * @param  SignInToTunnelCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedTunnelKey>
     */
    private function sealFor(SignInToTunnelCommand $command, Closure $seal): Option
    {
        $tunnelId = JournalTunnel::query()->forProvider($command->provider)->option()
            ->map(static fn (JournalTunnel $tunnel): string => $tunnel->id)
            ->getOrCall(static fn (): string => new JournalTunnel()->newUniqueId());

        return new Some($this->keys->seal($tunnelId, $command->signIn->key, $seal));
    }

    /**
     * Keeps the sign-in, and ends the one that was there before. The first tunnel someone signs in to goes on at once.
     *
     * @param  SignInToTunnelCommand  $command
     * @param  Actor  $actor
     * @param  StagedSeal<SealedTunnelKey>  $seal
     * @return Generator<mixed, EndTunnelSignIn|EraseLinkKey, mixed, JournalTunnel>
     */
    public function handle(SignInToTunnelCommand $command, Actor $actor, StagedSeal $seal): Generator
    {
        $this->asked->requireStill($command->seen);

        $tunnel = JournalTunnel::of($command->provider, $seal->take()->map(self::tunnelIdOf(...)));
        $replaced = EndTunnelSignIn::of($tunnel->asResource());
        $sealed = $seal->takeWhen(static fn (SealedTunnelKey $key): bool => $key->tunnelId === $tunnel->id)->get();

        if ($tunnel->isOtherAccount($command->signIn)) {
            $this->dependents->end();
        }

        $tunnel->signIn($actor, $sealed->reference, $command->signIn);

        yield from $this->useUnlessAnotherIs($tunnel);

        yield from $replaced;

        return $tunnel;
    }

    /**
     * The id of the tunnel the key is for.
     *
     * @param  SealedTunnelKey  $key
     * @return string
     */
    private static function tunnelIdOf(SealedTunnelKey $key): string
    {
        return $key->tunnelId;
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
