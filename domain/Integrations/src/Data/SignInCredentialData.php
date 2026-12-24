<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\SignInType;
use Domain\Integrations\OpenApi\SpecificationNode;
use SensitiveParameter;

/**
 * One value a request needs to sign in, by the name the service gives it. A key also names its header or query value.
 */
final class SignInCredentialData extends JournalData
{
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
