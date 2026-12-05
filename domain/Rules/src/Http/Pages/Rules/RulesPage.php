<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Concerns\MakesRowsOneByOne;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use Domain\Rules\Http\View\RuleListSearch;
use Domain\Rules\Models\Rule;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Rules page: every rule, searched and paged newest first, and the one chosen read beside the list.
 *
 * @extends ListPage<Rule>
 */
#[TypeScript]
abstract class RulesPage extends ListPage
{
    use MakesRowsOneByOne;

    public const string COMPONENT = 'rules/Index';

    /**
     * Takes the repository the list of rules is read from.
     */
    public function __construct(
        #[Hidden, FromContainer(RuleRepository::class)]
        public readonly RuleRepository $ruleItems,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Rules';
    }

    protected function query(): Builder
    {
        return $this->ruleItems->query();
    }

    private function rowOf(Rule $model): ListPageItemData
    {
        $rule = $model->asResource();
        $line = "Rule {$rule->number} · {$rule->status->label()}";
        $address = route('rules.rule', ['rule' => $rule->id], false);
        $href = $this->keepingListQuery($address);

        return new ListPageItemData(key: $rule->id, label: $rule->text, line: $line, href: $href);
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'No rules yet', 'A rule holds for every agent until it is removed.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'Rules', 'A rule holds for every agent until it is removed. Choose one to read it.');
    }

    protected function note(): string|null
    {
        if ($this->ruleItems->isAwaitingReview()) {
            return null;
        }

        return 'No rules awaiting review';
    }

    protected function searchLabel(): string
    {
        return 'Search rules';
    }

    protected function searchProvider(): string
    {
        return RuleListSearch::class;
    }
}
