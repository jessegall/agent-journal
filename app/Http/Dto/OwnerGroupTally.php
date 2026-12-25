<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Domains\RecordTally;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Enums\OwnerGroupRank;
use App\Http\Support\OwnerGroupReader;

/**
 * How many records of one group a list holds, in one of its sections, and the newest of them.
 */
final readonly class OwnerGroupTally
{
    /**
     * @param  OwnerGroup  $group
     * @param  non-empty-list<RecordTally>  $tallies  one for each owner and status in it
     * @param  Option<string>  $section  the key of the section; none on a page without sections
     */
    public function __construct(
        public OwnerGroup $group,
        private array $tallies,
        public Option $section = new None(),
    ) {}

    /**
     * The groups in the order they stand.
     *
     * @param  list<self>  $groups
     * @return list<self>
     */
    public static function inOrder(array $groups): array
    {
        usort($groups, static fn (self $a, self $b): int => $a->compareTo($b));

        return $groups;
    }

    /**
     * What names the group among those of every section.
     */
    public function key(): string
    {
        return implode('.', [...$this->section, $this->group->key]);
    }

    /**
     * How many records it holds.
     */
    public function total(): int
    {
        return array_sum(array_column($this->tallies, 'total'));
    }

    /**
     * How many of its records the owner has itself.
     */
    public function totalOf(string $ownerId): int
    {
        $ofOwner = array_filter(
            $this->tallies,
            static fn (RecordTally $tally): bool => OwnerGroupReader::ownerOf($tally) === $ownerId,
        );

        return array_sum(array_column($ofOwner, 'total'));
    }

    /**
     * The group with the action that narrows the list to it before its others.
     */
    public function openedAloneBy(PageActionData $action): self
    {
        return clone ($this, ['group' => $this->group->withFirstAction($action)]);
    }

    /**
     * Whether it holds the records of a chat.
     */
    public function isChat(): bool
    {
        return $this->group->rank === OwnerGroupRank::Chat;
    }

    /**
     * The values its records have in the columns they are counted by.
     *
     * @return list<list<string|null>>
     */
    public function values(): array
    {
        return array_column($this->tallies, 'values');
    }

    /**
     * Compares two groups for their order: by rank, and the one with the newest record first.
     */
    private function compareTo(self $other): int
    {
        return [$this->group->rank->value, $other->newestId()] <=> [$other->group->rank->value, $this->newestId()];
    }

    /**
     * The id of the newest record it holds.
     */
    private function newestId(): string
    {
        return max(array_column($this->tallies, 'newestId'));
    }
}
