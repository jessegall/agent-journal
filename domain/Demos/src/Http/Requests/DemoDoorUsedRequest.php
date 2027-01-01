<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A run that was used.
 */
#[Scoped]
final class DemoDoorUsedRequest extends DemoDoorRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'demo' => ['required', 'ulid'],
            'run' => ['required', 'integer', 'min:1'],
        ];
    }
}
