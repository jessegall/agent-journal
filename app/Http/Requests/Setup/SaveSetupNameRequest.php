<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * The first and last name the first account's setup is given.
 */
final class SaveSetupNameRequest extends FormRequest
{
    /**
     * The rules the names follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'first_name' => [
                'required',
                'string',
                'max:120',
            ],
            'last_name' => [
                'nullable',
                'string',
                'max:120',
            ],
        ];
    }

    /**
     * The refusals the user reads.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'first_name.required' => __('core.requests.setup.save_name.messages.first_name.required'),
        ];
    }

    /**
     * The first name given.
     */
    public function firstName(): string
    {
        return $this->string('first_name')->trim()->toString();
    }

    /**
     * The last name given; empty when none was.
     */
    public function lastName(): string
    {
        return $this->string('last_name')->trim()->toString();
    }
}
