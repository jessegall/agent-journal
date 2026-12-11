<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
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
        ];
    }

    /**
     * The login to start.
     */
    public function login(): StartAccountLoginData
    {
        $provider = $this->enum('provider', AccountProvider::class);
        $label = $this->string('label')->toString();

        return new StartAccountLoginData($provider, $label);
    }
}
