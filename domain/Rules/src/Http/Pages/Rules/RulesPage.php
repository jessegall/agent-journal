<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Concerns\MakesRowsOneByOne;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Pages\Rules\Resolvers\MissingRuleResolver;
use Domain\Rules\Http\Pages\Rules\Resolvers\RuleViewResolver;
use Domain\Rules\Http\Requests\RulesRequest;
use Domain\Rules\Http\View\RuleListSearch;
use Domain\Rules\Models\Rule;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Rules page: every rule, searched and paged newest first, and the one chosen read beside the list.
 *
 * @extends ListPage<Rule>
 */
#[TypeScript]
final class RulesPage extends ListPage
{
    use MakesRowsOneByOne;

    public const string COMPONENT = 'rules/Index';

    public function __construct(
        #[Resolver(RuleViewResolver::class)]
        public readonly RuleView|Optional $selected,
        #[Resolver(MissingRuleResolver::class)]
        public readonly PageNoticeData|Optional $missing,
        #[Hidden, FromContainer(RulesRequest::class)]
        public readonly RulesRequest $request,
        #[Hidden, FromContainer(RuleRepository::class)]
        public readonly RuleRepository $rules,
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
        return $this->rules->query();
    }

    private function rowOf(Rule $model): ListPageRowData
    {
        $rule = $model->asResource();
        $line = "Rule {$rule->number} · {$rule->status->label()}";
        $href = $this->request->fullUrlWithQuery([RulesRequest::RULE_PARAMETER => $rule->id]);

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
        if ($this->rules->isAwaitingReview()) {
            return null;
        }

        return 'No rules awaiting review';
    }

    protected function selectedKey(): string|null
    {
        if (! $this->selected instanceof RuleView) {
            return null;
        }

        return $this->selected->id;
    }

    protected function clearedOnSearch(): array
    {
        return [RulesRequest::RULE_PARAMETER];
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
