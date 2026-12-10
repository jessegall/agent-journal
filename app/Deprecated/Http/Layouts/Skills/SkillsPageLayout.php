<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Skills;

use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\ListPage\ItemQuery;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Http\Pages\Skills\SkillShowPage;
use App\Deprecated\Http\View\Skills\SkillItem;
use App\Deprecated\Http\View\Skills\SkillItemBuilder;
use App\Deprecated\Http\View\Skills\SkillSearch;
use App\Deprecated\Skills\Enums\SkillStateFilter;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Skills page: every skill, on or off, searched and filtered. What fills the slot beside the list is each page's
 * own: where to start, or one skill's page.
 *
 * @extends ListPageLayout<SkillItem>
 *
 * @deprecated
 */
#[TypeScript]
abstract class SkillsPageLayout extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'skills/Index';

    #[Hidden, FromContainer(SkillSearch::class)]
    public SkillSearch $search;

    /**
     * The skills page, with what it reads the skills from.
     */
    public function __construct(
        #[Hidden, FromContainer(SkillItemBuilder::class)]
        public readonly SkillItemBuilder $skills,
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

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Skills)];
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

    protected function searchLabel(): string
    {
        return 'Search skills';
    }

    protected function searchProvider(): SkillSearch
    {
        return $this->search;
    }

    protected function filterType(): string
    {
        return SkillStateFilter::class;
    }

    /**
     * The list item that shows the skill.
     */
    protected function itemOf(SkillItem $item): ListPageItemData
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
        if (! $this->isSkillOn($item)) {
            return 'Off';
        }

        return match ($item->profileCount) {
            0 => 'No profiles',
            1 => '1 profile',
            default => "{$item->profileCount} profiles",
        };
    }

    private function isSkillOn(SkillItem $item): bool
    {
        return (bool) ($item->isOn);
    }
}
