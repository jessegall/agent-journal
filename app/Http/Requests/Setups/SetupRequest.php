<?php

declare(strict_types=1);

namespace App\Http\Requests\Setups;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about one of the owner's setup runs, named in the address.
 */
final class SetupRequest extends FormRequest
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
