<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Enums\SignInFieldType;
use Domain\Integrations\Enums\SignInType;
use Domain\Integrations\OpenApi\SpecificationNode;
use SensitiveParameter;

/**
 * One value a request needs to sign in, by the name the service gives it. A key also names its header or query value.
 */
final class SignInCredentialData extends JournalData
{
    /**
     * What the field of a user name ends with, after the name of its credential.
     */
    public const string USER = ':user';

    /**
     * What the field of a password ends with, after the name of its credential.
     */
    public const string PASSWORD = ':password';

    /**
     * @param  string  $name
     * @param  SignInType  $type
     * @param  Option<string>  $field  the header or query value that carries a key
     */
    public function __construct(
        public readonly string $name,
        public readonly SignInType $type,
        public readonly Option $field,
    ) {}

    /**
     * A bearer token with the name.
     */
    public static function token(string $name): self
    {
        return self::from([
            'name' => $name,
            'type' => SignInType::Bearer,
        ]);
    }

    /**
     * What a request needs for the scheme of a spec, with the header or the query value it stands in.
     */
    public static function ofScheme(SignInType $type, string $name, SpecificationNode $scheme): self
    {
        $hasField = $type->isOneOf(SignInType::Header, SignInType::Query);

        return self::from([
            'name' => $name,
            'type' => $type,
            'field' => $scheme->string('name')->filter(static fn (): bool => $hasField),
        ]);
    }

    /**
     * Where a request carries the value: its kind, with the header or the query value of a key.
     */
    public function position(): string
    {
        return $this->field->map(strtolower(...))
            ->map(fn (string $field): string => "{$this->type->value}:{$field}")
            ->getOrElse($this->type->value);
    }

    /**
     * The fields of it: two for a user name with its password, one for anything else.
     *
     * @return list<SignInFieldData>
     */
    public function fields(): array
    {
        if ($this->type->is(SignInType::Basic)) {
            $user = __('integrations.sign_in_fields.user');
            $password = __('integrations.sign_in_fields.password');

            return [
                SignInFieldData::from([
                    'name' => $this->name.self::USER,
                    'label' => $user,
                ]),
                self::keyField($this->name.self::PASSWORD, $password),
            ];
        }

        $label = __("integrations.sign_in_fields.{$this->type->value}", [
            'name' => $this->field->getOrElse($this->name),
        ]);

        return [self::keyField($this->name, $label)];
    }

    /**
     * A field that holds a key or a password.
     */
    private static function keyField(string $name, string $label): SignInFieldData
    {
        return SignInFieldData::from([
            'name' => $name,
            'label' => $label,
            'type' => SignInFieldType::Key,
        ]);
    }

    /**
     * The headers that sign in with the value; empty for a credential that stands in the query.
     *
     * @param  string  $value
     * @return array<string, string>
     */
    public function headersWith(#[SensitiveParameter] string $value): array
    {
        return match ($this->type) {
            SignInType::Bearer => ['Authorization' => implode(' ', ['Bearer', $value])],
            SignInType::Basic => ['Authorization' => implode(' ', ['Basic', base64_encode($value)])],
            SignInType::Header => [$this->field->get() => $value],
            SignInType::Query => [],
        };
    }

    /**
     * What signs in with the value in the query; empty for a credential that stands in a header.
     *
     * @param  string  $value
     * @return list<string>
     */
    public function queryWith(#[SensitiveParameter] string $value): array
    {
        if ($this->type->isNot(SignInType::Query)) {
            return [];
        }

        return [rawurlencode($this->field->get()).'='.rawurlencode($value)];
    }
}
