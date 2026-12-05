<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules\Resolvers;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\Resolver;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Requests\RulesRequest;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<PageNoticeData|Optional>
 */
final class RulesMissingResolver extends Resolver
{
    public function __construct(
        private readonly RulesRequest $request,
        private readonly RuleViewResolver $selected,
    ) {}

    public function resolve(): PageNoticeData|Optional
    {
        if ($this->request->chosenRuleId() === '' || $this->selected->resolve() instanceof RuleView) {
            return Optional::create();
        }

        return new PageNoticeData(Icon::Rules, 'This rule does not exist.', 'It may have been removed. Choose another rule.');
    }
}
