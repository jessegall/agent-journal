<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

final class RulesRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * The rule the address opens beside the list, or '' for none.
     */
    public function chosenRuleId(): string
    {
        if (! $this->hasRouteValue('rule')) {
            return '';
        }

        return $this->routeText('rule');
    }
}
