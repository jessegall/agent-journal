<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\OpenApi\SpecificationNode;

/**
 * One argument of an action: the name an agent gives it, the JSON schema of its value, and where the request carries it.
 */
final class ActionFieldData extends JournalData
{
    /**
     * @param  string  $name
     * @param  ActionPosition  $position
     * @param  string  $sentName  the name the service knows it by
     * @param  bool  $isRequired
     * @param  array<string, mixed>  $schema
     */
    public function __construct(
        public readonly string $name,
        public readonly ActionPosition $position,
        public readonly string $sentName,
        public readonly bool $isRequired,
        #[RawData('a JSON schema as the service wrote it')]
        public readonly array $schema = [],
    ) {}

    /**
     * An argument with the same name in the request.
     *
     * @param  string  $name
     * @param  ActionPosition  $position
     * @param  bool  $isRequired
     * @param  array<string, mixed>  $schema
     * @return self
     */
    public static function named(string $name, ActionPosition $position, bool $isRequired, array $schema): self
    {
        return self::from([
            'name' => $name,
            'position' => $position,
            'sentName' => $name,
            'isRequired' => $isRequired,
            'schema' => $schema,
        ]);
    }

    /**
     * One argument in the body for each property of the object's schema.
     *
     * @param  SpecificationNode  $schema
     * @param  bool  $isBodyRequired
     * @return list<self>
     */
    public static function ofProperties(SpecificationNode $schema, bool $isBodyRequired): array
    {
        $required = $schema->node('required')->texts();
        $fields = [];

        foreach ($schema->node('properties')->nodes() as $name => $property) {
            $isRequired = $isBodyRequired && in_array((string) $name, $required, true);

            $fields[] = self::named((string) $name, ActionPosition::Body, $isRequired, $property->values());
        }

        return $fields;
    }
}
