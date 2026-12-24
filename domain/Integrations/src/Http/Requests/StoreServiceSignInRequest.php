<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Integrations\Data\LinkedKeyData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Data\SignInFieldData;
use Domain\Integrations\Enums\SignInType;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * The way to sign in that was chosen, with a value for each of its fields.
 */
#[Scoped]
final class StoreServiceSignInRequest extends IntegrationRequest
{
    use ParsesOptionalInput;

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
            'keys' => ['array'],
            'keys.*' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * The values of the way, each under the name of its credential, or the saved key that was chosen for one.
     *
     * @param  SignInChoiceData  $choice
     * @param  string  $ownerId  whose saved keys may be chosen
     * @return SavedSignInData
     *
     * @throws ServiceDraftRefused when one is missing or cannot be sent
     */
    public function signIn(SignInChoiceData $choice, string $ownerId): SavedSignInData
    {
        $values = [];
        $linkedKeys = [];

        foreach ($choice->credentials as $credential) {
            $before = $this->userNameOf($credential);
            $field = $credential->name;

            if ($credential->type->is(SignInType::Basic)) {
                $field .= SignInFieldData::PASSWORD;
            }

            $tokens = $this->optionalString("keys.{$field}");

            foreach ($tokens as $token) {
                $linkedKeys[] = LinkedKeyData::from([
                    'credential' => $credential->name,
                    'token' => $token,
                    'ownerId' => $ownerId,
                    'before' => $before,
                ]);
            }

            if ($tokens->isEmpty()) {
                $values[$credential->name] = $before.$this->typed($field);
            }
        }

        return SavedSignInData::from([
            'values' => $values,
            'linkedKeys' => $linkedKeys,
        ]);
    }

    /**
     * The user name with the colon that stands before its password in one value; empty for a sign-in without one.
     *
     * @param  SignInCredentialData  $credential
     * @return string
     *
     * @throws ServiceDraftRefused
     */
    private function userNameOf(SignInCredentialData $credential): string
    {
        if ($credential->type->isNot(SignInType::Basic)) {
            return '';
        }

        $userName = $this->typed($credential->name.SignInFieldData::USER);

        if (str_contains($userName, ':')) {
            throw ServiceDraftRefused::signInIncomplete();
        }

        return "{$userName}:";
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

        if (! SavedSignInData::canSend($value)) {
            throw ServiceDraftRefused::signInIncomplete();
        }

        return $value;
    }
}
