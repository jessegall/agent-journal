<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Layouts\Rules;

use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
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
 * @extends ListPageLayout<Rule>
 */
#[TypeScript]
abstract class RulesPageLayout extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'rules/Index';

    #[Hidden, FromContainer(RuleListSearch::class)]
    public RuleListSearch $search;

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

    /**
     * The list item that shows the rule.
     */
    protected function itemOf(Rule $model): ListPageItemData
    {
        $rule = $model->asResource();
        $line = "Rule {$rule->number} · {$rule->status->label()}";
        $address = route('rules.rule', ['rule' => $rule->id], false);
        $href = $this->keepingListQuery($address);

        return ListPageItemData::link($rule->id, $rule->text, $line, $href);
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

    protected function searchProvider(): RuleListSearch
    {
        return $this->search;
    }
}
