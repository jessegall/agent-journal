<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Actors\Models;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Override;
use Tests\Engine\Fixtures\KnownOrigins;
use Tests\Engine\Fixtures\OutsidersDomain;
use Tests\Support\EngineTestCase;

/**
 * Makes actors that are no user and no agent here, with a domain that knows where they come from.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsOutsiders
{
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [OutsidersDomain::class];
    }

    /**
     * Someone of another journal, a person unless told otherwise.
     */
    private function outsider(
        string $name = 'Bolt',
        bool $isAgent = false,
        string $journalName = 'Journal of Ada',
    ): Actor {
        $actor = $this->unknownActor($name);

        KnownOrigins::$origins[$actor->actorId()] = new ActorOrigin($journalName, $isAgent);

        return $actor;
    }

    /**
     * A chat of the members that the guest is let in to; for someone of another journal it is the only one.
     */
    private function sharedInbox(Actor $guest, Actor ...$members): InboxContract
    {
        $inbox = $this->openInbox('Talk', ...$members);

        $this->letIn($guest, $inbox->id);

        $this->domain(InboxesApi::class)->addMember($inbox->id, $guest->actorId());

        return $inbox;
    }

    /**
     * Makes the inbox the one place someone of another journal may be; nothing for any other actor.
     */
    private function letIn(Actor $guest, string $inboxId): void
    {
        foreach (Option::fromArraysValue(KnownOrigins::$origins, $guest->actorId()) as $origin) {
            $place = new Some(RecordReference::to(Inbox::class, $inboxId));

            KnownOrigins::$origins[$guest->actorId()] = new ActorOrigin($origin->journalName, $origin->isAgent, $place);
        }
    }

    /**
     * An actor nothing here knows, as one whose domain was switched off.
     */
    private function unknownActor(string $name): Actor
    {
        $actor = new Models\Actor();

        $actor->name = $name;

        $actor->save();

        return $actor;
    }
}
