<?php

declare(strict_types=1);

namespace Tests\Support\ToolAnswers;

use Illuminate\Support\Str;
use stdClass;

/**
 * What an answer holds, as a JSON Schema: the types of its values, never the values themselves, apart from a text that is
 * the same in every answer. Two shapes make one that fits both.
 */
final readonly class AnswerShape
{
    /**
     * What stands for an id in an example.
     */
    private const string ID_EXAMPLE = '01J…';

    /**
     * The most characters of a text that stands as an example.
     */
    private const int EXAMPLE_LIMIT = 80;

    /**
     * @param  array<string, mixed>  $schema
     */
    private function __construct(private array $schema) {}

    /**
     * The shape a schema describes.
     *
     * @param  array<string, mixed>  $schema
     */
    public static function fromSchema(array $schema): self
    {
        return new self($schema);
    }

    /**
     * The shape of the text a tool answered with: of what it holds when it is JSON.
     */
    public static function ofAnswer(string $text, AnswerChoices $choices): self
    {
        if (Str::startsWith($text, ['{', '[']) && json_validate($text)) {
            return new self(self::schemaOf(json_decode($text), $choices));
        }

        return new self(['type' => 'string', ...self::examplesOf($text)]);
    }

    /**
     * The shape that fits both.
     */
    public function with(self $other): self
    {
        return new self(self::merge($this->schema, $other->schema));
    }

    /**
     * Whether every answer of the other shape also fits this one.
     */
    public function fits(self $other): bool
    {
        return self::comparable($this->schema) === self::comparable($this->with($other)->schema);
    }

    /**
     * The schema.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->schema;
    }

    /**
     * The schema of a decoded value.
     *
     * @param  mixed  $value
     * @param  AnswerChoices  $choices
     * @return array<string, mixed>
     */
    private static function schemaOf(mixed $value, AnswerChoices $choices): array
    {
        return match (true) {
            $value === null => [],
            is_bool($value) => ['type' => 'boolean'],
            is_int($value) => ['type' => 'integer'],
            is_float($value) => ['type' => 'number'],
            is_array($value) => self::schemaOfList($value, $choices),
            $value instanceof stdClass => self::schemaOfObject($value, $choices),
            default => self::schemaOfText((string) $value),
        };
    }

    /**
     * The schema of a text within an answer: only an id has an example.
     *
     * @param  string  $text
     * @return array<string, mixed>
     */
    private static function schemaOfText(string $text): array
    {
        if (Str::isUlid($text)) {
            return ['type' => 'string', 'examples' => [self::ID_EXAMPLE]];
        }

        return ['type' => 'string'];
    }

    /**
     * The schema of a list, with one that fits each of its items.
     *
     * @param  array<array-key, mixed>  $items
     * @param  AnswerChoices  $choices
     * @return array<string, mixed>
     */
    private static function schemaOfList(array $items, AnswerChoices $choices): array
    {
        $item = [];

        foreach ($items as $value) {
            $item = self::merge($item, self::schemaOf($value, $choices));
        }

        return ['type' => 'array', ...array_filter(['items' => $item])];
    }

    /**
     * The schema of an object. One whose keys are no names, such as a count for each rule, has no fields of its own.
     *
     * @param  stdClass  $object
     * @param  AnswerChoices  $choices
     * @return array<string, mixed>
     */
    private static function schemaOfObject(stdClass $object, AnswerChoices $choices): array
    {
        $values = get_object_vars($object);

        if (! array_all(array_keys($values), self::isName(...))) {
            return ['type' => 'object'];
        }

        $properties = [];

        foreach ($values as $name => $value) {
            $allowed = array_filter(['enum' => $choices->of($object, $name, $value)]);
            $properties[$name] = [...self::schemaOf($value, $choices), ...$allowed];
        }

        $required = array_keys(array_filter($values, static fn (mixed $value): bool => $value !== null));

        return array_filter(['type' => 'object', 'properties' => $properties, 'required' => $required]);
    }

    /**
     * Whether the key reads as the name of a field.
     */
    private static function isName(string|int $key): bool
    {
        return preg_match('/^[a-z_][A-Za-z0-9_]*$/', (string) $key) === 1;
    }

    /**
     * The text as an example, when it is short and holds no number that may differ in the next answer.
     *
     * @param  string  $text
     * @return array<string, list<string>>
     */
    private static function examplesOf(string $text): array
    {
        if (mb_strlen($text) > self::EXAMPLE_LIMIT || preg_match('/\d/', $text) === 1) {
            return [];
        }

        return ['examples' => [$text]];
    }

    /**
     * The schema that fits what each of the two describes; an empty one describes nothing yet.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array<string, mixed>
     */
    private static function merge(array $first, array $second): array
    {
        if ($first === [] || $second === []) {
            return $first === [] ? $second : $first;
        }

        if (isset($first['anyOf']) || isset($second['anyOf']) || ! self::haveOneType($first, $second)) {
            return self::mergeChoices($first, $second);
        }

        return match ($first['type']) {
            'object' => self::mergeObjects($first, $second),
            'array' => [
                'type' => 'array',
                ...array_filter(['items' => self::merge($first['items'] ?? [], $second['items'] ?? [])]),
            ],
            'string' => self::mergeTexts($first, $second),
            default => ['type' => $first['type'] === $second['type'] ? $first['type'] : 'number'],
        };
    }

    /**
     * Whether both hold the same type; a whole number is a number too.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return bool
     */
    private static function haveOneType(array $first, array $second): bool
    {
        $types = array_unique([$first['type'], $second['type']]);

        return count($types) === 1 || array_diff($types, ['integer', 'number']) === [];
    }

    /**
     * One object with the fields of both, of which only those both always have are required.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array<string, mixed>
     */
    private static function mergeObjects(array $first, array $second): array
    {
        $properties = $first['properties'] ?? [];

        foreach ($second['properties'] ?? [] as $name => $schema) {
            $properties[$name] = self::merge($properties[$name] ?? [], $schema);
        }

        $required = array_values(array_intersect($first['required'] ?? [], $second['required'] ?? []));

        return array_filter(['type' => 'object', 'properties' => $properties, 'required' => $required]);
    }

    /**
     * One text with the values of both, and the example they share.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array<string, mixed>
     */
    private static function mergeTexts(array $first, array $second): array
    {
        $values = array_values(array_unique([...$first['enum'] ?? [], ...$second['enum'] ?? []]));
        $examples = array_values(array_intersect($first['examples'] ?? [], $second['examples'] ?? []));

        return array_filter(['type' => 'string', 'enum' => $values, 'examples' => $examples]);
    }

    /**
     * A choice between the types of both, one schema for each type.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array<string, mixed>
     */
    private static function mergeChoices(array $first, array $second): array
    {
        $choices = [];

        foreach ([...$first['anyOf'] ?? [$first], ...$second['anyOf'] ?? [$second]] as $schema) {
            $choices[$schema['type']] = self::merge($choices[$schema['type']] ?? [], $schema);
        }

        ksort($choices);

        return ['anyOf' => array_values($choices)];
    }

    /**
     * The schema without its examples and with its names in order, to hold against another.
     *
     * @param  array<array-key, mixed>  $schema
     * @return array<array-key, mixed>
     */
    private static function comparable(array $schema): array
    {
        unset($schema['examples']);

        $sorted = array_map(
            static fn (mixed $value): mixed => is_array($value) ? self::comparable($value) : $value,
            $schema,
        );

        array_is_list($sorted) ? sort($sorted) : ksort($sorted);

        return $sorted;
    }
}
