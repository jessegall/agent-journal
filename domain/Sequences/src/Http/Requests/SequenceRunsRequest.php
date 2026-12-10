<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Requests;

use App\Deprecated\Http\Requests\Web\Concerns\ParsesRouteNumber;
use Domain\Sequences\Http\Requests\Concerns\ParsesRunsListAddress;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The runs list's address: the actor whose runs it shows, when one was chosen, and the page.
 *
 * @deprecated
 */
#[Scoped]
final class SequenceRunsRequest extends FormRequest
{
    use ParsesRouteNumber;
    use ParsesRunsListAddress;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'actor' => [
                'nullable',
                'string',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    /**
     * The number of the run the address asks for, or none on the list alone.
     */
    public function runNumber(): int|null
    {
        if ($this->route('run') === null) {
            return null;
        }

        return $this->routeNumber('run');
    }
}
