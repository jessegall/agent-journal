<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Enums\StateTone;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Data\AddressUseData;
use Domain\JournalLinks\Enums\AddressStatus;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Collection;

/**
 * Reads what uses the public address of the journal, and whether that works. Chats and invites of other users are only
 * counted.
 */
final readonly class AddressUseReader
{
    public function __construct(
        private CurrentActor $current,
        private ActorUserReader $users,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The shared chats and invites that need the address, and the shared chats that go on without it.
     *
     * @param  AddressStatus  $status
     * @return list<AddressUseData>
     */
    public function usesOf(AddressStatus $status): array
    {
        $visibleIds = $this->users->idsUnder($this->current->actor()->actorId());
        $hosted = JournalLink::query()->openAs(JournalLinkRole::Host)->get()->toBase();
        $joined = JournalLink::query()->openAs(JournalLinkRole::Guest)->get()->toBase();
        $invites = JournalInvite::query()->open()->newestFirst()->get()->toBase();

        $uses = [
            ...self::useOf('hosted', $this->chatNames($hosted, $visibleIds), $status),
            ...self::useOf('invites', self::namesOf($invites, 'label', $visibleIds), $status),
            self::newInvites($status),
        ];

        $joinedNames = $this->chatNames($joined, $visibleIds);

        if ($joinedNames !== '') {
            $line = $joinedNames.' · '.__('journal-links.tunnels.uses.joined.needs_none');

            $uses[] = self::working('joined', $line);
        }

        return $uses;
    }

    /**
     * What the address does for the chats or invites with these names; empty when there are none.
     *
     * @param  string  $type
     * @param  string  $names
     * @param  AddressStatus  $status
     * @return list<AddressUseData>
     */
    private static function useOf(string $type, string $names, AddressStatus $status): array
    {
        return $names === '' ? [] : [self::dependent($type, $names, $status)];
    }

    /**
     * Whether someone can be invited now.
     */
    private static function newInvites(AddressStatus $status): AddressUseData
    {
        return self::dependent('new', __('journal-links.tunnels.uses.new.line'), $status);
    }

    /**
     * Something that works as long as the address does.
     */
    private static function dependent(string $type, string $line, AddressStatus $status): AddressUseData
    {
        if ($status->is(AddressStatus::On)) {
            return self::working($type, $line);
        }

        $name = __("journal-links.tunnels.uses.{$type}.name");

        if ($status->is(AddressStatus::Starting)) {
            return new AddressUseData($name, $line, __('journal-links.tunnels.uses.waiting'), StateTone::Waiting);
        }

        return new AddressUseData($name, $line, __("journal-links.tunnels.uses.{$type}.stopped"), StateTone::Warn);
    }

    /**
     * Something that works.
     */
    private static function working(string $type, string $line): AddressUseData
    {
        $name = __("journal-links.tunnels.uses.{$type}.name");

        return new AddressUseData($name, $line, __('journal-links.tunnels.uses.works'), StateTone::Good);
    }

    /**
     * The names of the chats the user may read, with how many others there are.
     *
     * @param  Collection<int, JournalLink>  $links
     * @param  list<string>  $visibleIds
     * @return string
     */
    private function chatNames(Collection $links, array $visibleIds): string
    {
        $labels = $this->inboxes->findManyById($links->pluck('inbox_id')->flatMap(iterator_to_array(...))->all())
            ->pluck('label', 'id');

        $named = $links->map(static fn (JournalLink $link): array => [
            'actor_id' => $link->actor_id,
            'name' => $labels->get($link->inbox_id->getOrElse(''), $link->journal_name),
        ]);

        return self::namesOf($named, 'name', $visibleIds);
    }

    /**
     * The names of the rows of these actors, with how many others there are; empty without a row.
     *
     * @param  Collection<int, mixed>  $rows
     * @param  string  $key
     * @param  list<string>  $visibleIds
     * @return string
     */
    private static function namesOf(Collection $rows, string $key, array $visibleIds): string
    {
        [$own, $others] = $rows->partition(static fn (mixed $row): bool => in_array($row['actor_id'], $visibleIds, true));

        $parts = $own->pluck($key)->filter()->all();

        if ($others->isNotEmpty()) {
            $parts[] = trans_choice('journal-links.tunnels.uses.others', $others->count());
        }

        return implode(', ', $parts);
    }
}
