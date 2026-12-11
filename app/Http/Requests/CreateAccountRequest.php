<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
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
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'provider' => [
                'required',
                Rule::enum(AccountProvider::class),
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
        $provider = $this->enum('provider', AccountProvider::class);
        $label = $this->string('label')->toString();
        $secret = $this->string('secret')->trim()->toString();

        return new CreateAccountData($provider, $label, $secret);
    }

    /**
     * A new id for the account, which also names its login folder.
     */
    public function newAccountId(): string
    {
        return (string) Str::ulid();
    }
}
