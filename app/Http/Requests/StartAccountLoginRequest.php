<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A provider login to start: the provider and the name the account takes.
 */
final class StartAccountLoginRequest extends FormRequest
{
    /**
     * The provider is one the journal runs; the name is a short text.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(AccountProviderRegistry $providers): array
    {
        return [
            'provider' => [
                'required',
                Rule::in($providers->keys()),
            ],
            'label' => [
                'required',
                'string',
                'max:120',
            ],
        ];
    }

    /**
     * The login to start.
     */
    public function login(): StartAccountLoginData
    {
        return StartAccountLoginData::from($this->validated());
    }
}
