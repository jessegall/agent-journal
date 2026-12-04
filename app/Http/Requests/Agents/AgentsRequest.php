<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A visit to the Agents page, which may name the agent read beside the list.
 */
final class AgentsRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function isShowingOne(): bool
    {
        return $this->hasRouteValue('agent');
    }

    public function shownAgentId(): string
    {
        return $this->routeText('agent');
    }

    /**
     * The tab the address opens the agent at, General when it names none.
     */
    public function chosenTab(): string
    {
        if ($this->hasRouteValue('tab')) {
            return $this->routeText('tab');
        }

        return 'general';
    }
}
