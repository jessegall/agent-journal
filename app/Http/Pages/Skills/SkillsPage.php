<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Concerns\MakesRowsOneByOne;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\Skills\Resolvers\SkillReaderResolver;
use App\Http\View\Skills\SkillReader;
use App\Http\View\Skills\SkillRow;
use App\Http\View\Skills\SkillRows;
use App\Http\View\Skills\SkillSearch;
use App\Skills\Enums\SkillStateFilter;
use App\Skills\Shipped\JournalSkill;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills page: every skill, on or off, searched and filtered, and the one chosen read beside the list, where it is
 * turned on or off and given to profiles as Access or Mandatory (Home v6 steps 49 and 50).
 *
 * @extends ListPage<SkillRow>
 */
#[TypeScript]
final class SkillsPage extends ListPage
{
    use MakesRowsOneByOne;

    public const string COMPONENT = 'skills/Index';

    public function __construct(
        #[Resolver(SkillReaderResolver::class)]
        public readonly SkillReader|Optional $shown,
        #[Hidden, FromContainer(SkillRows::class)]
        public readonly SkillRows $skills,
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

    protected function selectedKey(): string|null
    {
        if ($this->shown instanceof SkillReader) {
            return $this->shown->skill->key;
        }

        return null;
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

    private function rowOf(SkillRow $row): ListPageRowData
    {
        $address = route('accounts.skill', ['skill' => $row->key], false);
        $href = $this->keepingListQuery($address);
        $line = "{$this->standingOf($row)} · {$row->description}";

        return new ListPageRowData(key: $row->key, label: $row->key, line: $line, href: $href);
    }

    /**
     * Off for a skill that is off, or else how many profiles get it.
     */
    private function standingOf(SkillRow $row): string
    {
        if (! $row->isOn) {
            return 'Off';
        }

        return match ($row->profileCount) {
            0 => 'No profiles',
            1 => '1 profile',
            default => "{$row->profileCount} profiles",
        };
    }
}
