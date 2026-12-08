<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Requests\RulesRequest;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * @extends PageDataResolver<RuleView|Optional>
 */
#[Scoped]
final class RuleViewDataResolver extends PageDataResolver
{
    public function __construct(private readonly RulesRequest $request) {}

    protected function resolveValue(): RuleView|Optional
    {
        return once($this->read(...));
    }

    private function read(): RuleView|Optional
    {
        $id = $this->request->targetId();

        $rule = RuleResolver::option($id)->resolve();

        return $rule->map(RuleView::of(...))->getOrElse(Optional::create());
    }
}
