<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A one-time code that arrived at a demo's address.
 */
#[Scoped]
final class DemoDoorOpenRequest extends DemoDoorRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ticket' => ['required', 'string', 'alpha_num', 'max:128'],
            'host' => ['required', 'string', 'max:255'],
            'origin' => ['required', 'string', 'max:255'],
        ];
    }
}
