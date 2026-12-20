<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\Option;
use Domain\Integrations\Support\OutsideText;

/**
 * Reads the schema of a value from a spec into one without references: only what says which values fit, and never deeper
 * or larger than an agent has use for. What is left out fits any value.
 */
final class SpecificationSchemaReader
{
    /**
     * The deepest nesting that is read.
     */
    private const int DEPTH_LIMIT = 6;

    /**
     * The most schemas one argument holds.
     */
    private const int SCHEMA_LIMIT = 300;

    /**
     * The most characters of a description.
     */
    private const int DESCRIPTION_CHARACTER_LIMIT = 200;

    /**
     * What is taken over as it stands.
     */
    private const array KEPT_RULES = [
        'type',
        'enum',
        'format',
        'minimum',
        'maximum',
        'minLength',
        'maxLength',
        'minItems',
        'maxItems',
    ];

    /**
     * The schemas read for the argument in hand.
     */
    private int $readCount = 0;

    public function __construct(private readonly SpecificationDocument $document) {}

    /**
     * The schema of one argument.
     *
     * @param  SpecificationNode  $node
     * @return array<string, mixed>
     */
    public function read(SpecificationNode $node): array
    {
        $this->readCount = 0;

        return $this->schemaOf($node, 0);
    }

    /**
     * The schema of the node at the depth; empty past a limit.
     *
     * @param  SpecificationNode  $node
     * @param  int  $depth
     * @return array<string, mixed>
     */
    private function schemaOf(SpecificationNode $node, int $depth): array
    {
        $this->readCount++;

        if ($depth > self::DEPTH_LIMIT || $this->readCount > self::SCHEMA_LIMIT) {
            return [];
        }

        $opened = $this->joined($this->document->open($node));
        $schema = array_intersect_key($opened->values(), array_flip(self::KEPT_RULES));

        $descriptions = $opened->string('description')->flatMap(
            OutsideText::plain(?, self::DESCRIPTION_CHARACTER_LIMIT),
        );

        foreach ($descriptions as $description) {
            $schema['description'] = $description;
        }

        foreach ($opened->child('items') as $items) {
            $schema['items'] = $this->schemaOf($items, $depth + 1);
        }

        return [...$schema, ...self::nullableTypeOf($opened), ...$this->objectRulesOf($opened, $depth)];
    }

    /**
     * The type of a schema that says it may be null, with null added; empty for any other.
     *
     * @param  SpecificationNode  $opened
     * @return array<string, list<string>>
     */
    private static function nullableTypeOf(SpecificationNode $opened): array
    {
        if (! $opened->holds('nullable', true)) {
            return [];
        }

        return $opened->string('type')
            ->map(static fn (string $type): array => ['type' => [$type, 'null']])
            ->getOrElse([]);
    }

    /**
     * What an object of the schema holds; empty for a schema that names no properties.
     *
     * @param  SpecificationNode  $opened
     * @param  int  $depth
     * @return array<string, mixed>
     */
    private function objectRulesOf(SpecificationNode $opened, int $depth): array
    {
        $properties = $opened->node('properties');

        if ($properties->isEmpty()) {
            return [];
        }

        $rules = [
            'type' => 'object',
            'properties' => array_map($this->schemaOf(?, $depth + 1), $properties->nodes()),
        ];

        foreach (Option::fromValue($opened->node('required')->texts()) as $required) {
            $rules['required'] = $required;
        }

        return $rules;
    }

    /**
     * The node with the properties of every schema it is made of.
     */
    private function joined(SpecificationNode $opened): SpecificationNode
    {
        $joined = $opened->without(['allOf']);

        foreach ($opened->node('allOf')->nodes() as $schema) {
            $this->readCount++;

            if ($this->readCount > self::SCHEMA_LIMIT) {
                return $joined;
            }

            $joined = self::merged($this->joined($this->document->open($schema)), $joined);
        }

        return $joined;
    }

    /**
     * Both nodes as one, with the properties and the required names of both.
     */
    private static function merged(SpecificationNode $first, SpecificationNode $second): SpecificationNode
    {
        $joined = [...$first->values(), ...$second->values()];

        foreach (['properties', 'required'] as $name) {
            $both = [...$first->node($name)->values(), ...$second->node($name)->values()];

            foreach (Option::fromValue($both) as $values) {
                $joined[$name] = $values;
            }
        }

        return SpecificationNode::of($joined);
    }
}
