<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Concerns\MakesRowsOneByOne;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Models\Rule;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Domain\Rules\Http\View\RuleListSearch;

/**
 * The Rules page: every rule, searched and paged newest first, and the one chosen read beside the list.
 *
 * @extends ListPage<Rule>
 */
#[TypeScript]
final class RulesPage extends ListPage
{
    use MakesRowsOneByOne;

    private const string RULE_PARAMETER = 'rule';

    #[Computed]
    public RuleView|null $selected {
        get => $this->selectedRule();
    }

    /**
     * What the reader shows for a chosen rule that is gone; null while the chosen rule is there or none is chosen.
     */
    #[Computed]
    public PageNoticeData|null $missing {
        get => $this->missingNotice();
    }

    public function __construct(
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
        #[Hidden, FromContainer(RuleRepository::class)]
        public readonly RuleRepository $rules,
    ) {}

    protected function title(): string
    {
        return 'Rules';
    }

    protected function query(): Builder
    {
        return $this->rules->query();
    }

    private function rowOf(Rule $model): ListPageRowData
    {
        $rule = $model->asResource();
        $line = "Rule {$rule->number} · {$rule->status->label()}";
        $href = $this->request->fullUrlWithQuery([self::RULE_PARAMETER => $rule->id]);

        return new ListPageRowData(key: $rule->id, label: $rule->text, line: $line, href: $href);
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
        return $this->rules->isAwaitingReview() ? null : 'No rules awaiting review';
    }

    protected function selectedKey(): string|null
    {
        return $this->selected?->id;
    }

    protected function clearedOnSearch(): array
    {
        return [self::RULE_PARAMETER];
    }

    protected function searchLabel(): string
    {
        return 'Search rules';
    }

    protected function searchProvider(): string
    {
        return RuleListSearch::class;
    }

    private function selectedRule(): RuleView|null
    {
        if ($this->chosenRuleId() === '') {
            return null;
        }

        return $this->rules->view($this->chosenRuleId())->getOrElse(null);
    }

    private function missingNotice(): PageNoticeData|null
    {
        if ($this->chosenRuleId() === '' || $this->selected !== null) {
            return null;
        }

        return new PageNoticeData(Icon::Rules, 'This rule does not exist.', 'It may have been removed. Choose another rule.');
    }

    private function chosenRuleId(): string
    {
        return $this->request->string(self::RULE_PARAMETER)->toString();
    }
}
