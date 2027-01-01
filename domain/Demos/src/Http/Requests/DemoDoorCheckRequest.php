<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * An address, and the grant of a cookie when one came.
 */
#[Scoped]
final class DemoDoorCheckRequest extends DemoDoorRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'host' => ['required', 'string', 'max:255'],
            'grant' => ['nullable', 'string', 'alpha_num', 'max:128'],
        ];
    }
}
