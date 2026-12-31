<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Names the shelf to clear.
 */
#[Scoped]
class ShelfRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['shelf' => ['required', 'string', 'max:20']];
    }
}
