<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Data\SignInFieldData;
use Domain\Integrations\Enums\SignInType;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The way to sign in that was chosen, with a value for each of its fields.
 */
#[Scoped]
final class StoreServiceSignInRequest extends FormRequest
{
    /**
     * What a value looks like: one printable line.
     */
    private const string VALUE = '/\A[\x20-\x7E]+\z/';

    /**
     * Without a way the service is used without a new sign-in.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'choice' => ['nullable', 'string'],
            'values' => ['array'],
            'values.*' => ['nullable', 'string', 'max:8000'],
        ];
    }

    /**
     * The values of the way, each under the name of its credential.
     *
     * @param  SignInChoiceData  $choice
     * @return SavedSignInData
     *
     * @throws ServiceDraftRefused when one is missing or cannot be sent
     */
    public function signIn(SignInChoiceData $choice): SavedSignInData
    {
        $values = [];

        foreach ($choice->credentials as $credential) {
            $values[$credential->name] = $this->valueOf($credential);
        }

        return SavedSignInData::from(['values' => $values]);
    }

    /**
     * The value of the credential; a user name and its password stand in one, with a colon between them.
     *
     * @param  SignInCredentialData  $credential
     * @return string
     *
     * @throws ServiceDraftRefused
     */
    private function valueOf(SignInCredentialData $credential): string
    {
        if ($credential->type->isNot(SignInType::Basic)) {
            return $this->typed($credential->name);
        }

        $userName = $this->typed($credential->name.SignInFieldData::USER);

        if (str_contains($userName, ':')) {
            throw ServiceDraftRefused::signInIncomplete();
        }

        return "{$userName}:{$this->typed($credential->name.SignInFieldData::PASSWORD)}";
    }

    /**
     * What was typed in the field.
     *
     * @param  string  $field
     * @return string
     *
     * @throws ServiceDraftRefused
     */
    private function typed(string $field): string
    {
        $value = $this->string("values.{$field}")->trim()->toString();

        if (preg_match(self::VALUE, $value) !== 1) {
            throw ServiceDraftRefused::signInIncomplete();
        }

        return $value;
    }
}
