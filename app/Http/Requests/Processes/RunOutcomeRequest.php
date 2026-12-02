<?php

declare(strict_types=1);

namespace App\Http\Requests\Processes;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The run a notification's outcome page reads, by its id in the address.
 */
final class RunOutcomeRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function runId(): string
    {
        return $this->routeText('run');
    }
}
