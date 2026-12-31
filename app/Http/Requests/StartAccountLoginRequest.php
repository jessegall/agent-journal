<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * A provider login to start: the provider, and the account to sign in to again if any.
 */
#[Scoped]
final class StartAccountLoginRequest extends AccountRequest
{
    /**
     * The provider is one the journal runs; an account is named by its id.
     *
     * @return array<string, list<mixed>>
     */
    #[Override]
    public function rules(): array
    {
        $providers = $this->makeApi(AccountProviderRegistry::class);

        return [
            'provider' => ['required', Rule::in($providers->keys())],
            'accountId' => ['nullable', 'ulid'],
        ];
    }

    /**
     * The login to start.
     */
    public function login(): StartAccountLoginData
    {
        return StartAccountLoginData::validateAndCreate($this->validated());
    }
}
