<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\StartJoining;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Dto\NewGuestLink;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Support\OutsideName;
use Override;

/**
 * @implements StagesData<StartJoiningCommand>
 */
#[Handles(StartJoiningCommand::class)]
final readonly class StartJoiningHandler extends CommandHandler implements StagesData
{
    public function __construct(private StagedSeals $seals) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  StartJoiningCommand  $command
     * @return StagedSeal<string>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * A key of its own for the link, sealed; none when the actor tried the invite before.
     *
     * @param  StartJoiningCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<string>
     */
    private function sealFor(StartJoiningCommand $command, Closure $seal): Option
    {
        $actorId = $command->authenticatedActorId;

        if (JournalLink::query()->forActorId($actorId)->withCode($command->invite->code)->option()->isDefined()) {
            return new None();
        }

        return new Some($seal(LinkSecret::make(), $actorId));
    }

    /**
     * Gives the link of the invite, made now when the actor did not try it before.
     *
     * @param  StartJoiningCommand  $command
     * @param  Actor  $actor
     * @param  StagedSeal<string>  $seal
     * @return JournalLink
     */
    public function handle(StartJoiningCommand $command, Actor $actor, StagedSeal $seal): JournalLink
    {
        $known = JournalLink::query()->forActor($actor)->withCode($command->invite->code)->option();

        return $known->getOrCall(fn (): JournalLink => $this->newLink($actor, $command->invite, $seal));
    }

    /**
     * A link that waits for the other journal, with a key of its own.
     *
     * @param  Actor  $actor
     * @param  InviteLink  $invite
     * @param  StagedSeal<string>  $seal
     * @return JournalLink
     */
    private function newLink(Actor $actor, InviteLink $invite, StagedSeal $seal): JournalLink
    {
        $keyReference = $seal->take()->get();
        $journalName = OutsideName::of($invite->host);

        $new = new NewGuestLink($invite->address(), $journalName, LinkSecret::digestOf($invite->code), $keyReference);

        return JournalLink::createForGuest($actor, $new);
    }
}
