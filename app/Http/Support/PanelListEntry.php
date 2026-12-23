<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\PanelItemData;
use Illuminate\Database\Eloquent\Model;

/**
 * The place of an item in the list of a panel, read before the item itself is built: its key, its group, and the facts
 * its item is made of, by which the list knows whether the panel holds it as it is now.
 */
final readonly class PanelListEntry
{
    /**
     * How many characters of the digest of the facts are kept.
     */
    private const int DIGEST_LENGTH = 16;

    /**
     * @param  string  $key
     * @param  list<mixed>|array<string, mixed>  $facts  what the item shows, apart from the age of a moment
     * @param  Option<ListItemGroupData>  $group  none in a list without groups
     */
    public function __construct(
        public string $key,
        private array $facts,
        private Option $group = new None(),
    ) {}

    /**
     * The entry of a record in the group, read with only the columns its item shows.
     */
    public static function ofRecord(Model $record, ListItemGroupData $group): self
    {
        return new self((string) $record->getKey(), $record->getAttributes(), new Some($group));
    }

    /**
     * The entry of a record in a list without groups, read with only the columns its item shows.
     */
    public static function ofUngroupedRecord(Model $record): self
    {
        return new self((string) $record->getKey(), $record->getAttributes());
    }

    /**
     * The key of its group, or the one of the items without a group.
     */
    public function groupKey(): string
    {
        return $this->group
            ->map(static fn (ListItemGroupData $group): string => $group->key)
            ->getOrElse(PanelItemData::UNGROUPED);
    }

    /**
     * Where its group stands among the groups of the list; an item in no group stands first.
     */
    public function groupPosition(): int
    {
        return $this->group->map(static fn (ListItemGroupData $group): int => $group->position)->getOrElse(0);
    }

    /**
     * The digest of the facts and the group in the list at the address, as an item opens its record from there.
     */
    public function digestAt(string $address): string
    {
        $text = json_encode([$address, $this->groupKey(), $this->facts], JSON_THROW_ON_ERROR);

        return substr(hash('sha256', $text), 0, self::DIGEST_LENGTH);
    }
}
