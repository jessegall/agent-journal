<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use App\Http\Attributes\DataResolver;
use App\Engine\Pages\Enums\Icon;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Layouts\Rules\RulesPageLayout;
use Domain\Rules\Http\Pages\Rules\Resolvers\RuleViewDataResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One rule beside the Rules list, at its own address; for a rule the address names that is gone, its reader shows
 * the page's start notice instead.
 *
 * @deprecated
 */
#[TypeScript]
final class RuleShowPage extends RulesPageLayout
{
    public const string ROUTE = 'rules.rule';

    #[DataResolver(RuleViewDataResolver::class)]
    public ClosureLazy|RuleView|Optional $target;

    #[Hidden, FromContainer(RuleViewDataResolver::class)]
    public RuleViewDataResolver $rule;

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/rules/partials/RuleReader');
    }

    protected function startNotice(): PageNoticeData
    {
        $rule = $this->rule->resolve();

        if (! $this->isRuleView($rule)) {
            return new PageNoticeData(Icon::Rules, 'This rule does not exist.', 'It may have been removed. Choose another rule.');
        }

        return parent::startNotice();
    }

    protected function selectedKey(): string|null
    {
        $rule = $this->rule->resolve();

        if (! $this->isRuleView($rule)) {
            return null;
        }

        return $rule->id;
    }

    /**

     * @phpstan-assert-if-true RuleView $rule

     */
    private function isRuleView(mixed $rule): bool
    {
        return $rule instanceof RuleView;
    }
}
