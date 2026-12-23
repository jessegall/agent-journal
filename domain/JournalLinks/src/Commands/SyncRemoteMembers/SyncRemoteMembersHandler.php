<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SyncRemoteMembers;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Illuminate\Support\Collection;

#[Handles(SyncRemoteMembersCommand::class)]
final readonly class SyncRemoteMembersHandler extends CommandHandler
{
    /**
     * How many members one link ever gets, also those who left: another journal cannot fill this one with names.
     */
    private const int MOST_EVER = 100;

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Adds who is new or back, gives who is known the name they have now, and takes who left out of the chat.
     *
     * @param  JournalLink  $link
     * @param  list<NewRemoteMember>  $members
     * @return JournalLink
     */
    public function handle(JournalLink $link, array $members): JournalLink
    {
        $given = new Collection($members)->keyBy('remoteId');
        $known = $link->members()->with('root')->get()->keyBy('remote_id');
        $room = max(0, self::MOST_EVER - $known->count());

        foreach ($given->diffKeys($known)->take($room) as $new) {
            $this->inboxes->addMember($link->inbox_id->get(), RemoteMember::create($link, $new)->actor_id);
        }

        foreach ($known as $remoteId => $member) {
            if ($given->has($remoteId)) {
                $this->keep($link, $member, $given[$remoteId]);
            } elseif ($member->takesPart()) {
                $this->part($link, $member);
            }
        }

        return $link;
    }

    /**
     * Gives the member what their journal calls them now, and lets who had left in again.
     */
    private function keep(JournalLink $link, RemoteMember $member, NewRemoteMember $now): void
    {
        $isBack = ! $member->takesPart();

        $member->follow($now);

        if ($isBack) {
            $this->inboxes->addMember($link->inbox_id->get(), $member->actor_id);
        }
    }

    /**
     * Takes the member out of the chat, unless someone here did so before.
     */
    private function part(JournalLink $link, RemoteMember $member): void
    {
        $member->leave();

        $filters = InboxFilters::forActor($member)->only($link->inbox_id->get());

        foreach ($this->inboxes->findMany($filters) as $inbox) {
            $this->inboxes->removeMember($inbox->id, $member->actor_id);
        }
    }
}
