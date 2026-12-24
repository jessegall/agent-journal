<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\DropJoining\DropJoiningCommand;
use Domain\JournalLinks\Commands\FinishJoining\FinishJoiningCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JoinRefusal;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Joins another journal with an invite, in three steps: keep the key, ask the other journal, open the chat. It is no
 * command, so nothing here waits in the database while the other journal answers.
 */
final readonly class JournalJoiner
{
    public function __construct(
        private CommandBus $commands,
        private JournalLinkClient $client,
        private SecretStorage $secrets,
        private ChatHosts $hosts,
        private LocalMembers $members,
        private JournalName $name,
    ) {}

    /**
     * The link with the chat of the invite. An invite that was tried before is tried again with the same key, so a lost
     * answer never costs the invite or makes a second chat.
     */
    public function join(JoinJournalData $data): JournalLinkResource
    {
        $invite = InviteLink::of($data->link);
        $link = $this->commands->dispatch(new StartJoiningCommand($invite));

        if ($link->state->isNot(JournalLinkState::Joining)) {
            return $link->inboxId->isDefined() ? $link : throw JournalLinkRefused::notJoined(JoinRefusal::Used);
        }

        $answer = $this->client->accept($invite->address(), $this->questionOf($link, $invite));

        if ($answer instanceof JoinRefusal) {
            $this->dropWhenFinal($link, $answer);

            throw JournalLinkRefused::notJoined($answer);
        }

        return $this->commands->dispatch(new FinishJoiningCommand($link->id, $answer));
    }

    /**
     * What the other journal is asked: its code, the key of the link, this journal's name and who takes part.
     */
    private function questionOf(JournalLinkResource $link, InviteLink $invite): AcceptRequestData
    {
        $host = $this->hosts->of($link->actorId)->getOrThrow(JournalLinkRefused::nobodyToJoin());
        $key = $this->secrets->open($link->keyReference->get(), $link->actorId);

        return new AcceptRequestData(
            $invite->code,
            $key,
            new JournalNameData($this->name->value()),
            $this->members->tell(array_map(static fn (Actor $member): string => $member->actorId(), $host->members)),
            ContractVersion::KNOWN_KINDS,
            ContractVersion::SPOKEN,
        );
    }

    /**
     * Forgets a link that never opens; one that was not reached is kept for another try.
     */
    private function dropWhenFinal(JournalLinkResource $link, JoinRefusal $why): void
    {
        if ($why->isFinal()) {
            $this->commands->dispatch(new DropJoiningCommand($link->id));
        }
    }
}
