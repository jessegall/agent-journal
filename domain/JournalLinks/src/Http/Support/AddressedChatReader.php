<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Data\AddressedChatData;
use Domain\JournalLinks\Dto\AddressedChats;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Collection;

/**
 * Reads the chats and invites a change of the address is about. Those of other users are only counted.
 */
final readonly class AddressedChatReader
{
    public function __construct(
        private CurrentActor $current,
        private ActorUserReader $users,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Those of the whole journal, as the current actor may see them.
     */
    public function read(): AddressedChats
    {
        $visibleIds = $this->users->idsUnder($this->current->actor()->actorId());
        $hosted = JournalLink::query()->openAs(JournalLinkRole::Host)->get()->toBase();
        $joined = JournalLink::query()->openAs(JournalLinkRole::Guest)->get()->toBase();
        $invites = JournalInvite::query()->open()->newestFirst()->get()->toBase();

        $endings = $hosted->flatMap(static fn (JournalLink $link): array => [...$link->quietEndAt()]);

        return new AddressedChats(
            $this->chatsOf($hosted, $visibleIds),
            self::invitesOf($invites, $visibleIds),
            $this->chatsOf($joined, $visibleIds),
            $hosted->count(),
            Option::fromValue($endings->min()),
        );
    }

    /**
     * The chats of these links by the name they have here.
     *
     * @param  Collection<int, JournalLink>  $links
     * @param  list<string>  $visibleIds
     * @return list<AddressedChatData>
     */
    private function chatsOf(Collection $links, array $visibleIds): array
    {
        [$own, $others] = self::splitByReach($links, $visibleIds);

        $inboxIds = $own->flatMap(static fn (JournalLink $link): array => [...$link->inbox_id])->values()->all();
        $labels = $this->inboxes->findManyById($inboxIds)->pluck('label', 'id');

        $chats = $own->map(static fn (JournalLink $link): AddressedChatData => new AddressedChatData(
            $labels->get($link->inbox_id->getOrElse(''), $link->journal_name),
            $link->journal_name,
        ));

        return [...$chats->values(), ...self::countOf($others)];
    }

    /**
     * The invites by the chat they open.
     *
     * @param  Collection<int, JournalInvite>  $invites
     * @param  list<string>  $visibleIds
     * @return list<AddressedChatData>
     */
    private static function invitesOf(Collection $invites, array $visibleIds): array
    {
        [$own, $others] = self::splitByReach($invites, $visibleIds);

        $kind = __('journal-links.tunnels.question.invite');

        $open = $own->map(static fn (JournalInvite $invite): AddressedChatData => new AddressedChatData(
            $invite->label,
            $kind,
        ));

        return [...$open->values(), ...self::countOf($others)];
    }

    /**
     * The rows of these actors first, then those of others.
     *
     * @template TRow of JournalLink|JournalInvite
     *
     * @param  Collection<int, TRow>  $rows
     * @param  list<string>  $visibleIds
     * @return Collection<int<0, 1>, Collection<int, TRow>>
     */
    private static function splitByReach(Collection $rows, array $visibleIds): Collection
    {
        return $rows->partition(static fn (JournalLink|JournalInvite $row): bool => in_array(
            $row->actor_id,
            $visibleIds,
            true,
        ));
    }

    /**
     * How many there are of other users; nothing without any.
     *
     * @param  Collection<int, covariant JournalLink|JournalInvite>  $others
     * @return list<AddressedChatData>
     */
    private static function countOf(Collection $others): array
    {
        if ($others->isEmpty()) {
            return [];
        }

        return [new AddressedChatData(trans_choice('journal-links.tunnels.uses.others', $others->count()))];
    }
}
