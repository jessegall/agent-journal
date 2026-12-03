<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Requests\RulesRequest;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Container\Attributes\Scoped;

/** @extends Resolver<RuleView|null> */
#[Scoped]
final class SelectedRuleResolver extends Resolver
{
    public function __construct(private readonly RulesRequest $request, private readonly RuleRepository $rules) {}

    public function resolve(): RuleView|null
    {
        return once($this->read(...));
    }

    private function read(): RuleView|null
    {
        $id = $this->request->chosenRuleId();

        if ($id === '') {
            return null;
        }

        return $this->rules->view($id)->getOrElse(null);
    }
}
