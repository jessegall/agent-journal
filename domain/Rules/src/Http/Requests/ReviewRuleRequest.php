<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\Concerns\ParsesSelectedProject;
use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Which proposed rule to review, named by the route; by the record's number; a number no record has is not found
 * before any work; an approval may name the project or Global it holds for.
 */
#[Scoped]
final class ReviewRuleRequest extends FormRequest
{
    use ParsesRouteNumber;
    use ParsesSelectedProject;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly RuleResolver $rule,

    ) {}

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->projectRules();
    }

    public function ruleId(): string
    {
        return $this->rule->numbered($this->routeNumber('rule'))->resolveOrThrow(new NotFoundHttpException())->id;
    }
}
