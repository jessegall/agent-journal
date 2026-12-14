<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * An account connected from a pasted secret: its provider, a name and the secret.
 */
final class CreateAccountRequest extends FormRequest
{
    /**
     * The provider is one the journal runs; the name and the secret are short texts.
     *
     * @param  AccountProviderRegistry  $providers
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
            'secret' => [
                'required',
                'string',
                'max:4000',
            ],
        ];
    }

    /**
     * The account to create, in a new folder of its own.
     */
    public function account(): CreateAccountData
    {
        return CreateAccountData::from($this->validated());
    }

    /**
     * A new id for the account, which also names its login folder.
     */
    public function newAccountId(): string
    {
        return (string) Str::ulid();
    }
}
