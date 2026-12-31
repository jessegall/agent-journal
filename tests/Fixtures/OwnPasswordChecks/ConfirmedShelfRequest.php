<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnPasswordChecks;

use App\Engine\Bus\Attributes\PasswordRequired;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Leaves the password to the journal.
 */
#[PasswordRequired('core.words.clear')]
final class ConfirmedShelfRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['shelf' => ['required']];
    }

    public function isKnown(Guard $guard, Factory $factory): bool
    {
        $factory->validate([], []);

        return $guard->check();
    }
}
