<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\Enums\BodyFormat;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * One action of an imported service as its owner reviewed it: what it is called, where its request goes, and what it
 * takes. A changed action gets a new version.
 */
final class IntegrationActionData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  ActionMethod  $method
     * @param  string  $target  the path below the service's address, or the name of the remote tool
     * @param  BodyFormat  $format
     * @param  bool  $isRead  whether it only reads
     * @param  list<ActionFieldData>  $fields
     * @param  list<SignInCredentialData>  $signIn  everything its request signs in with; empty for a public one
     * @param  int  $version  the version of the account it was last changed in
     * @param  Option<string>  $description  what the service says it does
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ActionMethod $method,
        public readonly string $target,
        public readonly BodyFormat $format,
        public readonly bool $isRead,
        #[DataCollectionOf(ActionFieldData::class)]
        public readonly array $fields = [],
        #[DataCollectionOf(SignInCredentialData::class)]
        public readonly array $signIn = [],
        public readonly int $version = 1,
        public readonly Option $description = new None(),
    ) {}

    /**
     * The action under the version.
     */
    public function atVersion(int $version): self
    {
        return self::from([
            ...$this->all(),
            'version' => $version,
        ]);
    }

    /**
     * The action whose request signs in with the parts.
     *
     * @param  list<SignInCredentialData>  $credentials
     * @return self
     */
    public function signingInWith(array $credentials): self
    {
        return self::from([
            ...$this->all(),
            'signIn' => $credentials,
        ]);
    }

    /**
     * Whether both do exactly the same with the same arguments, whatever their labels and versions.
     */
    public function isSameAs(self $other): bool
    {
        return $this->fingerprint() === $other->fingerprint();
    }

    /**
     * Whether an argument stands in the query or in a header under one of the names.
     *
     * @param  list<string>  $names  in small letters
     * @return bool
     */
    public function takesBesideBody(array $names): bool
    {
        return array_any($this->fields, static fn (ActionFieldData $field): bool => (
            $field->position->isOneOf(ActionPosition::Query, ActionPosition::Header)
            && in_array(strtolower($field->sentName), $names, true)
        ));
    }

    /**
     * The JSON schema of everything the action takes, which accepts no other argument.
     *
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        $required = array_filter($this->fields, static fn (ActionFieldData $field): bool => $field->isRequired);

        return [
            'type' => 'object',
            'properties' => array_column($this->fields, 'schema', 'name'),
            'required' => array_column($required, 'name'),
            'additionalProperties' => false,
        ];
    }

    /**
     * A digest of everything that decides what the action does.
     */
    private function fingerprint(): string
    {
        $shape = array_diff_key($this->toArray(), array_flip(['label', 'description', 'version']));

        return hash('sha256', json_encode(self::inKeyOrder($shape), JSON_THROW_ON_ERROR));
    }

    /**
     * The value with the keys of every map in it sorted, so a value stored where the keys come back in another order,
     * such as a jsonb column, has the same fingerprint; lists keep their order.
     */
    private static function inKeyOrder(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $sorted = array_map(self::inKeyOrder(...), $value);

        if (! array_is_list($sorted)) {
            ksort($sorted);
        }

        return $sorted;
    }
}
