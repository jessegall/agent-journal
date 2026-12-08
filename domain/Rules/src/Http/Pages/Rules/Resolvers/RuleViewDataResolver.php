<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Requests\RulesRequest;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * @extends PageDataResolver<RuleView|Optional>
 */
#[Scoped]
final class RuleViewDataResolver extends PageDataResolver
{
    public function __construct(private readonly RulesRequest $request, private readonly RuleRepository $rules) {}

    protected function resolveValue(): RuleView|Optional
    {
        return once($this->read(...));
    }

    private function read(): RuleView|Optional
    {
        $id = $this->request->targetId();

        return $this->rules->view($id)->getOrElse(Optional::create());
    }
}
