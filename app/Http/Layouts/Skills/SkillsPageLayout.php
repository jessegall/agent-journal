<?php

declare(strict_types=1);

namespace App\Http\Layouts\Skills;

use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\Skills\SkillShowPage;
use App\Http\View\Skills\SkillItem;
use App\Http\View\Skills\SkillItems;
use App\Http\View\Skills\SkillSearch;
use App\Skills\Enums\SkillStateFilter;
use App\Skills\Shipped\JournalSkill;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Skills page: every skill, on or off, searched and filtered. What fills the slot beside the list is each page's
 * own: where to start, or one skill's page.
 *
 * @extends ListPageLayout<SkillItem>
 */
#[TypeScript]
abstract class SkillsPageLayout extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'skills/Index';

    /**
     * The skills page, with what it reads the skills from.
     */
    public function __construct(
        #[Hidden, FromContainer(SkillItems::class)]
        public readonly SkillItems $skills,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Skills';
    }

    protected function query(): ItemQuery
    {
        return ItemQuery::of($this->skills->all());
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Skills,
            'No skills here',
            'A skill is a file of instructions an agent reads. Choose another filter to see the others.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Skills,
            'Skills',
            'A skill is a file of instructions an agent reads. Choose one to read it and to choose which profiles get it.',
        );
    }

    protected function actions(): PageActionSetData
    {
        $journal = new JournalSkill()->key();
        $href = route('accounts.skill', ['skill' => $journal], false);

        return PageActionSetData::led(PageActionData::visit('Open journal', $href));
    }

    protected function searchLabel(): string
    {
        return 'Search skills';
    }

    protected function searchProvider(): string
    {
        return SkillSearch::class;
    }

    protected function filterType(): string
    {
        return SkillStateFilter::class;
    }

    private function itemOf(SkillItem $item): ListPageItemData
    {
        $address = route(SkillShowPage::ROUTE, ['skill' => $item->key], false);
        $href = $this->keepingListQuery($address);
        $line = "{$this->standingOf($item)} · {$item->description}";

        return ListPageItemData::link($item->key, $item->key, $line, $href);
    }

    /**
     * Off for a skill that is off, or else how many profiles get it.
     */
    private function standingOf(SkillItem $item): string
    {
        if (! $item->isOn) {
            return 'Off';
        }

        return match ($item->profileCount) {
            0 => 'No profiles',
            1 => '1 profile',
            default => "{$item->profileCount} profiles",
        };
    }
}
