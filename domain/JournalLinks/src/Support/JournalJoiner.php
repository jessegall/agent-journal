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
use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JoinRefusal;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Joins another journal with an invite, in three steps: keep the key, send the request, open the chat. It is no
 * command, so nothing here waits in the database while the other journal answers.
 */
final readonly class JournalJoiner
{
    public function __construct(
        private CommandBus $commands,
        private JournalLinkClient $client,
        private SecretStorage $secrets,
        private ChatHostFinder $hosts,
        private LocalMemberReader $members,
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

        if ($link->state->is(JournalLinkStatus::Joining)) {
            return $this->finish($link, $invite);
        }

        return $this->joinedBefore($link);
    }

    /**
     * Sends the request, and opens the chat once the other journal let this one in.
     */
    private function finish(JournalLinkResource $link, InviteLink $invite): JournalLinkResource
    {
        $response = $this->client->accept($invite->address(), $this->questionOf($link, $invite));

        if ($response instanceof JoinRefusal) {
            $this->dropWhenFinal($link, $response);

            throw JournalLinkRefused::notJoined($response);
        }

        return $this->commands->dispatch(new FinishJoiningCommand($link->id, $response));
    }

    /**
     * The link that has its chat already; refused when that chat is gone.
     */
    private function joinedBefore(JournalLinkResource $link): JournalLinkResource
    {
        if ($link->inboxId->isEmpty()) {
            throw JournalLinkRefused::notJoined(JoinRefusal::Used);
        }

        return $link;
    }

    /**
     * What the other journal gets: its code, the key of the link, this journal's name and who takes part.
     */
    private function questionOf(JournalLinkResource $link, InviteLink $invite): AcceptRequestData
    {
        $host = $this->hosts->of($link->actorId)->getOrThrow(JournalLinkRefused::withoutOwner());
        $key = $this->secrets->open($link->keyReference->get(), $link->actorId);

        $memberIds = array_map(static fn (Actor $member): string => $member->actorId(), $host->members);

        $members = $this->members->among($memberIds);

        return AcceptRequestData::new($invite->code, $key, $this->name->toContract(), $members);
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
