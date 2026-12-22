<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A provider login to start: the provider and the name the account takes.
 */
#[Scoped]
final class StartAccountLoginRequest extends FormRequest
{
    /**
     * The provider is one the journal runs; the name is a short text.
     *
     * @param  AccountProviderRegistry  $providers
     * @return array<string, list<mixed>>
     */
    public function rules(AccountProviderRegistry $providers): array
    {
        return ['provider' => ['required', Rule::in($providers->keys())]];
    }

    /**
     * The login to start.
     */
    public function login(): StartAccountLoginData
    {
        return StartAccountLoginData::validateAndCreate($this->validated());
    }
}
