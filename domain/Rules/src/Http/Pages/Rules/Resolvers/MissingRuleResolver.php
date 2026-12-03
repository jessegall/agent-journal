<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules\Resolvers;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\Resolver;
use Domain\Rules\Http\Requests\RulesRequest;

/** @extends Resolver<PageNoticeData|null> */
final class MissingRuleResolver extends Resolver
{
    public function __construct(
        private readonly RulesRequest $request,
        private readonly SelectedRuleResolver $selected,
    ) {}

    public function resolve(): PageNoticeData|null
    {
        if ($this->request->chosenRuleId() === '' || $this->selected->resolve() !== null) {
            return null;
        }

        return new PageNoticeData(Icon::Rules, 'This rule does not exist.', 'It may have been removed. Choose another rule.');
    }
}
