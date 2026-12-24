<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\StartJoining;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Dto\NewGuestLink;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Support\OutsideName;

#[Handles(StartJoiningCommand::class)]
final readonly class StartJoiningHandler extends CommandHandler
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * Gives the link of the invite, made now when the actor did not try it before.
     */
    public function handle(StartJoiningCommand $command, Actor $actor): JournalLink
    {
        // Two clicks at once wait for each other on the actor's row, so an invite never gets two keys.
        Models\Actor::query()->whereKey($actor->actorId())->lockForUpdate()->value('id');

        $known = JournalLink::query()->forActor($actor)->withCode($command->invite->code)->option();

        return $known->getOrCall(fn (): JournalLink => $this->newLink($actor, $command->invite));
    }

    /**
     * A link that waits for the other journal, with a key of its own.
     */
    private function newLink(Actor $actor, InviteLink $invite): JournalLink
    {
        $keyReference = $this->secrets->seal(LinkSecret::make(), $actor->actorId());
        $journalName = OutsideName::of($invite->host);

        $new = new NewGuestLink($invite->address(), $journalName, LinkSecret::digestOf($invite->code), $keyReference);

        return JournalLink::createForGuest($actor, $new);
    }
}
