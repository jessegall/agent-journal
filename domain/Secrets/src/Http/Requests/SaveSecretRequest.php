<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Requests;

use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Data\SecretValueData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The name and the value typed for a secret. What was typed is checked by the values of the command.
 */
#[Scoped]
class SaveSecretRequest extends SecretRequest
{
    /**
     * Both are texts; only a new secret has a name.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string'],
            'value' => ['required', 'string'],
        ];
    }

    /**
     * What the new secret is saved with.
     */
    public function secret(): CreateSecretData
    {
        return CreateSecretData::new($this->string('name')->trim()->toString(), $this->value());
    }

    /**
     * The value as it was typed.
     */
    public function value(): SecretValueData
    {
        return SecretValueData::new($this->string('value')->toString());
    }
}
