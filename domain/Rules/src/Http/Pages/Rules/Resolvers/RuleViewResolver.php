<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Http\Requests\RulesRequest;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<RuleView|Optional>
 */
#[Scoped]
final class RuleViewResolver extends Resolver
{
    public function __construct(private readonly RulesRequest $request, private readonly RuleRepository $rules) {}

    public function resolve(): RuleView|Optional
    {
        return once($this->read(...));
    }

    private function read(): RuleView|Optional
    {
        $id = $this->request->chosenRuleId();

        if ($id === '') {
            return Optional::create();
        }

        return $this->rules->view($id)->getOrElse(Optional::create());
    }
}
