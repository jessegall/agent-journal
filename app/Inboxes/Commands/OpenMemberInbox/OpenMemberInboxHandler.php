<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenMemberInbox;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Contracts\InboxRepository;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Time\Contracts\ServerClock;
use PhpOption\Option;

/**
 * The inbox the members reach together: the one holding their address, else the oldest inbox with exactly these
 * members, else a new one under the title or the members' names. A title never makes a new inbox nor renames one.
 */
final readonly class OpenMemberInboxHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Dependencies ]----------

        private ActorBatchLabelProvider $labels,
        private InboxRepository $inboxes,
        private ServerClock $clock,

    ) {}

    public function handle(OpenMemberInboxCommand $command): Inbox
    {
        $members = InboxMemberGroup::of($command->members);
        $key = $members->key();
        $existing = $this->existingInbox($members, $key);

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return $this->createInbox($members, $command->title, $key);
    }

    /**
     * The inbox that holds the members' address, else the oldest with exactly these members, which takes the address.
     *
     * @return Option<Inbox>
     */
    private function existingInbox(InboxMemberGroup $members, string $key): Option
    {
        $found = InboxMemberSetResolver::locking()->option($key)->resolve();

        if ($found->isDefined()) {
            return Option::fromValue(InboxResolver::locking()->one($found->get()->inbox_id)->resolve());
        }

        $oldest = Option::fromValue($this->inboxes->oldestWithExactly($members));
        $oldest->forAll(static fn (Inbox $inbox) => $inbox->createInboxMemberSet($key));

        return $oldest;
    }

    private function labelOf(InboxMemberGroup $members): string
    {
        $names = $this->labels->labelsFor($members->actors);

        $labels = array_map(
            static fn (ActorReference $actor): string => $names->nameOf($actor) ?? $actor->text(),
            $members->actors,
        );

        return implode(', ', $labels);
    }

    private function createInbox(InboxMemberGroup $members, string|null $title, string $key): Inbox
    {
        $inbox = Inbox::create($title ?? $this->labelOf($members));

        foreach ($members->actors as $actor) {
            $inbox->createInboxMember($actor, $this->clock->now());
        }

        $inbox->createInboxMemberSet($key);

        return $inbox;
    }
}
