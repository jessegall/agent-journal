<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\SignInType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a sign-in form.
 */
#[TypeScript]
final class SignInFieldData extends JournalData
{
    /**
     * What the field of a user name ends with, after the name of its credential.
     */
    public const string USER = ':user';

    /**
     * What the field of a password ends with, after the name of its credential.
     */
    public const string PASSWORD = ':password';

    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly bool $isSecret,
    ) {}

    /**
     * Every field of the way to sign in.
     *
     * @param  SignInChoiceData  $choice
     * @return list<self>
     */
    public static function ofChoice(SignInChoiceData $choice): array
    {
        $fields = [];

        foreach ($choice->credentials as $credential) {
            $fields = [...$fields, ...self::ofCredential($credential)];
        }

        return $fields;
    }

    /**
     * The fields of a credential: two for a user name with its password, one for anything else.
     *
     * @param  SignInCredentialData  $credential
     * @return list<self>
     */
    private static function ofCredential(SignInCredentialData $credential): array
    {
        if ($credential->type->is(SignInType::Basic)) {
            return [
                new self($credential->name.self::USER, __('integrations.sign_in_fields.user'), false),
                new self($credential->name.self::PASSWORD, __('integrations.sign_in_fields.password'), true),
            ];
        }

        $label = __("integrations.sign_in_fields.{$credential->type->value}", [
            'name' => $credential->field->getOrElse($credential->name),
        ]);

        return [new self($credential->name, $label, true)];
    }
}
