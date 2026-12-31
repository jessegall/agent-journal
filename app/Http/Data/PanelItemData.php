<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Requests\PanelListRequest;
use App\Http\Support\AgeWords;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An item of a list in the panel beside a page: an item of a list page with the group it stands in and a short text at
 * its right end.
 */
#[TypeScript]
class PanelItemData extends ListPageItemData
{
    /**
     * The key of the items that stand in no group.
     */
    public const string UNGROUPED = 'ungrouped';

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  Option<string>  $line
     * @param  Option<IconStatus>  $iconStatus
     * @param  Option<string>  $iconStatusLabel
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  Option<string>  $href
     * @param  Option<ListItemGroupData>  $group  the group it stands in; none in a list without groups
     * @param  Option<string>  $note  a short text at its right end, such as how long an agent works
     * @param  Option<int>  $number  the number of its record, in front of the title
     * @param  Option<PanelItemMarkData>  $mark  the product mark it leads with instead of its icon
     * @param  Option<string>  $aside  quiet words with the title of an item with a mark, such as the role of an agent
     * @param  Option<string>  $noteLine  the quietest words of such an item, such as what an agent runs on
     * @param  Option<string>  $version  what the panel sends back to say it holds this item; none outside such a list
     * @param  Option<CarbonImmutable>  $wordsHoldUntil  when its words about an age change; none without such words
     * @param  bool  $hasEnded  whether its record is over, which makes the item quiet
     * @param  Option<string>  $noteTime  the moment whose age stands in the place of its note; none for a note of words
     * @param  Option<PanelItemFocusData>  $focus  none for an item no agent has in focus
     * @param  Option<ListFactsData>  $facts  what stands on its second line; none for one with a line
     * @param  Option<string>  $lineHref  where its line leads by itself; none for a line that is only words
     */
    public function __construct(
        string $key,
        string $label,
        Icon|ExtensionIcon $icon,
        Option $line,
        Option $iconStatus,
        Option $iconStatusLabel,
        Option $contextMenu,
        Option $href,
        public readonly Option $group,
        public readonly Option $note,
        public readonly Option $number = new None(),
        public readonly Option $mark = new None(),
        public readonly Option $aside = new None(),
        public readonly Option $noteLine = new None(),
        public readonly Option $version = new None(),
        #[Hidden]
        public readonly Option $wordsHoldUntil = new None(),
        public readonly bool $hasEnded = false,
        public readonly Option $noteTime = new None(),
        public readonly Option $focus = new None(),
        Option $facts = new None(),
        public readonly Option $lineHref = new None(),
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: $icon,
            iconStatus: $iconStatus,
            iconStatusLabel: $iconStatusLabel,
            contextMenu: $contextMenu,
            href: $href,
            facts: $facts,
        );
    }

    /**
     * The item whose line leads to the address by itself, apart from where the item opens.
     *
     * @param  Option<string>  $href
     * @return static
     */
    public function withLineHref(Option $href): static
    {
        return clone ($this, ['lineHref' => $href]);
    }

    /**
     * The item in a group of its list.
     */
    public function inGroup(ListItemGroupData $group): static
    {
        return clone ($this, ['group' => new Some($group)]);
    }

    /**
     * The item, quiet when its record is over.
     */
    public function endedWhen(bool $hasEnded): static
    {
        return clone ($this, ['hasEnded' => $hasEnded]);
    }

    /**
     * The item with the number of its record in front of its title.
     */
    public function withNumber(int $number): static
    {
        return clone ($this, ['number' => new Some($number)]);
    }

    /**
     * The item with a short text at its right end.
     */
    public function withNote(string $note): static
    {
        return clone ($this, ['note' => new Some($note)]);
    }

    /**
     * The item with how long ago the moment was at its right end, which the page itself keeps up to date.
     */
    public function withNoteTime(CarbonInterface $time): static
    {
        return clone ($this, ['noteTime' => new Some($time->toIso8601String())]);
    }

    /**
     * The item marked as one an agent has in focus.
     */
    public function withFocus(PanelItemFocusData $focus): static
    {
        return clone ($this, ['focus' => new Some($focus)]);
    }

    /**
     * The item with a last, quiet line, whatever the user leaves out of the list.
     */
    public function withNoteLine(string $noteLine): static
    {
        return clone ($this, ['noteLine' => new Some($noteLine)]);
    }

    /**
     * The item with the product mark in a ring in front of it, in the colour of its status.
     */
    public function withMark(PanelItemMarkData $mark): static
    {
        return clone ($this, ['mark' => new Some($mark)]);
    }

    /**
     * The item with quiet words with its title; without them when there are none.
     *
     * @param  Option<string>  $aside
     * @return static
     */
    public function withAside(Option $aside): static
    {
        return clone ($this, ['aside' => $aside]);
    }

    /**
     * The item opening its record at the address, such as in the panel beside a page.
     */
    public function opensAt(string $href): static
    {
        return clone ($this, ['href' => new Some($href)]);
    }

    /**
     * The item, whose words say how long ago the moment was.
     */
    public function sayingAgeOf(CarbonInterface $time): static
    {
        return clone ($this, ['wordsHoldUntil' => new Some(AgeWords::agoHoldsUntil($time))]);
    }

    /**
     * The item, whose words count the minutes since the moment.
     */
    public function countingMinutesSince(CarbonInterface $time): static
    {
        return clone ($this, ['wordsHoldUntil' => new Some(AgeWords::minutesHoldUntil($time))]);
    }

    /**
     * The item with the version by which the panel says it holds it, made of the digest of what it shows.
     */
    public function ofVersion(string $digest): static
    {
        $version = PanelListRequest::versionOf($digest, $this->wordsHoldUntil);

        return clone ($this, ['version' => new Some($version)]);
    }

    /**
     * The key of the group it stands in, or the one of the items without a group.
     */
    public function groupKey(): string
    {
        $key = $this->group->map(static fn (ListItemGroupData $group): string => $group->key);

        return $key->getOrElse(self::UNGROUPED);
    }

    /**
     * Where its group stands among the groups of the list; an item in no group stands first.
     */
    public function groupPosition(): int
    {
        return $this->group->map(static fn (ListItemGroupData $group): int => $group->position)->getOrElse(0);
    }
}
