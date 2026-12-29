<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Data\AddressedChatData;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\AddressFingerprint;
use Domain\JournalLinks\Support\MachineTunnel;
use Domain\JournalLinks\Support\PublicAddress;
use Domain\JournalLinks\Support\TunnelAddressDependents;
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
        private MachineTunnel $machines,
        private AddressFingerprint $fingerprint,
        private PublicAddress $own,
        private TunnelAddressDependents $dependents,
    ) {}

    /**
     * Those of the whole journal, as the current actor may see them.
     */
    public function read(): AddressUsage
    {
        $visibleIds = $this->users->idsUnder($this->current->actor()->actorId());
        $hosted = JournalLink::query()->openAs(JournalLinkRole::Host)->get()->toBase();
        $joined = JournalLink::query()->openAs(JournalLinkRole::Guest)->get()->toBase();
        $invites = JournalInvite::query()->open()->newestFirst()->get()->toBase();

        $endings = $hosted->flatMap(static fn (JournalLink $link): array => [...$link->quietEndAt()]);

        return new AddressUsage(
            $this->chatsOf($hosted, $visibleIds),
            self::invitesOf($invites, $visibleIds),
            $this->chatsOf($joined, $visibleIds),
            $hosted->count(),
            Option::fromValue($endings->min()),
            $invites->count(),
            Option::when($this->machines->isOn(), AddressedChatData::from([
                'name' => __('journal-links.tunnels.question.machines'),
            ])),
            $this->fingerprint->current(),
            $this->own->isPublic(),
            $this->linksNeeding(),
        );
    }

    /**
     * The row of what else is kept at the address of the tunnel; none without any.
     *
     * @return Option<AddressedChatData>
     */
    private function linksNeeding(): Option
    {
        $count = $this->dependents->count();

        return Option::when($count > 0, AddressedChatData::from([
            'name' => trans_choice('journal-links.tunnels.uses.links', $count),
        ]));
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

        $chats = $own->map(static fn (JournalLink $link): AddressedChatData => AddressedChatData::from([
            'name' => self::nameOf($link, $labels),
            'journal' => $link->journal_name,
        ]));

        return [...$chats->values(), ...self::countOf($others)];
    }

    /**
     * The name of the chat here; that of the other journal for a chat without one.
     *
     * @param  JournalLink  $link
     * @param  Collection<string, string>  $labels  of the chats, by their id
     * @return string
     */
    private static function nameOf(JournalLink $link, Collection $labels): string
    {
        foreach ($link->inbox_id as $inboxId) {
            return $labels->get($inboxId, $link->journal_name);
        }

        return $link->journal_name;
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

        $open = $own->map(static fn (JournalInvite $invite): AddressedChatData => AddressedChatData::from([
            'name' => $invite->label,
            'journal' => __('journal-links.tunnels.question.invite'),
        ]));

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

        $name = trans_choice('journal-links.tunnels.uses.others', $others->count());

        return [AddressedChatData::from(['name' => $name])];
    }
}
