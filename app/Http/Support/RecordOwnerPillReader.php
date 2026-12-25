<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\AudienceReader;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderPillData;
use App\Http\Dto\OwnerGroup;
use App\Http\Enums\OwnerGroupRank;
use App\Http\Menus\RecordShareMenuExtension;

/**
 * Reads the chat a record stands in and with whom it is shared, each with what a user can do about it.
 */
final readonly class RecordOwnerPillReader
{
    public function __construct(
        private RecordShareMenuExtension $sharing,
        private RecordOwnerFilter $owners,
        private OwnerGroupReader $ownerGroups,
        private AudienceReader $audiences,
    ) {}

    /**
     * The group the record stands under in its list; none for a record nobody has.
     *
     * @param  RecordReference  $record
     * @return Option<OwnerGroup>
     */
    public function groupOf(RecordReference $record): Option
    {
        return $this->owners->ownerIdOf($record)
            ->map(fn (string $ownerId): OwnerGroup => $this->ownerGroups->groupsOf([$ownerId])[$ownerId]);
    }

    /**
     * The chat of the group when it is one, and with whom the record is shared; none for a record that belongs to
     * nobody.
     *
     * @param  RecordReference  $record
     * @param  Option<OwnerGroup>  $group
     * @return list<ReaderPillData>
     */
    public function pillsOf(RecordReference $record, Option $group = new None()): array
    {
        $actions = $this->sharing->actionsFor($record);

        if ($actions === []) {
            return [];
        }

        $chat = $group
            ->filter(static fn (OwnerGroup $of): bool => $of->rank === OwnerGroupRank::Chat)
            ->map(static fn (OwnerGroup $of): ReaderPillData => self::chatPill($of, array_slice($actions, 1)));

        return [...$chat, $this->sharedPill($record, array_slice($actions, 0, 1))];
    }

    /**
     * The chat the record stands in, with the ways to it and the way to another one.
     *
     * @param  OwnerGroup  $group
     * @param  list<PageActionData>  $actions
     * @return ReaderPillData
     */
    private static function chatPill(OwnerGroup $group, array $actions): ReaderPillData
    {
        return ReaderPillData::from([
            'title' => __('core.list.owner_filter.title'),
            'actions' => [...$group->actions, ...$actions],
            'value' => $group->label,
            'detail' => $group->detail,
            'icon' => $group->icon,
            'mark' => $group->mark,
        ]);
    }

    /**
     * With whom the record is shared: every name, and only the way to share it while there is none.
     *
     * @param  RecordReference  $record
     * @param  list<PageActionData>  $actions
     * @return ReaderPillData
     */
    private function sharedPill(RecordReference $record, array $actions): ReaderPillData
    {
        $shared = RecordShare::query()->ofRecords($record->type, [$record->id])->get()
            ->map(static fn (RecordShare $share): Audience => $share->audience())
            ->values()
            ->all();

        $names = $this->audiences->namesOf($shared);

        if ($names === []) {
            return ReaderPillData::from([
                'title' => __('core.receivers.share.shared'),
                'actions' => $actions,
                'icon' => Icon::Invite,
                'emptyLabel' => __('core.receivers.share.pill'),
            ]);
        }

        return ReaderPillData::from([
            'title' => __('core.receivers.share.shared'),
            'actions' => $actions,
            'value' => implode(', ', $names),
        ]);
    }
}
