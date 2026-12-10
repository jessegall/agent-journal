<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Accounts\Setup;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The name setup's first step sends: the first name, which it cannot go on without, and the last name.
 *
 * @deprecated
 */
#[Scoped]
final class AccountNameRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'firstName' => [
                'required',
                'string',
                'max:100',
            ],
            'lastName' => [
                'nullable',
                'string',
                'max:100',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['firstName.required' => 'Please enter your first name.'];
    }

    public function firstName(): string
    {
        return $this->string('firstName')->trim()->value();
    }

    public function lastName(): string
    {
        return $this->string('lastName')->trim()->value();
    }
}
