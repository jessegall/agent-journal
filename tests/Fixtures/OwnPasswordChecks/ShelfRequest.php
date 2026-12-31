<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnPasswordChecks;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks the password in the post itself.
 */
final class ShelfRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'current_password:web']];
    }
}
