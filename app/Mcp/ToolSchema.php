<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;

/**
 * What a tool takes or gives back, or one field of it, as its JSON Schema says it. A null among the types is left out, as
 * it says only that the field may be empty.
 */
final readonly class ToolSchema
{
    private const string EMPTY = 'null';

    /**
     * @param  array<string, mixed>  $schema
     */
    private function __construct(
        #[RawData('a JSON schema, whose keys are the standard')]
        private array $schema,
    ) {}

    /**
     * What the tool takes.
     */
    public static function of(Tool $tool): self
    {
        return self::ofValue($tool->toArray()['inputSchema'] ?? []);
    }

    /**
     * What a tool gives back, as recorded.
     *
     * @param  array<string, mixed>  $schema
     * @return self
     */
    public static function ofAnswer(array $schema): self
    {
        return new self($schema);
    }

    /**
     * The fields inside it, by name.
     *
     * @return array<string, self>
     */
    public function fields(): array
    {
        return array_map(self::ofValue(...), $this->listOf('properties'));
    }

    /**
     * Whether it needs the field with the name.
     */
    public function requires(string $name): bool
    {
        return in_array($name, $this->listOf('required'), true);
    }

    /**
     * What it says about itself.
     *
     * @return Option<string>
     */
    public function description(): Option
    {
        return Option::fromArraysValue($this->schema, 'description')->filter(is_string(...));
    }

    /**
     * What stands for a value of it; none when it gives no example.
     *
     * @return Option<string>
     */
    public function example(): Option
    {
        return Option::fromArraysValue($this->listOf('examples'), 0)->filter(is_string(...));
    }

    /**
     * What each item of the list it holds is; none for what holds no list.
     *
     * @return Option<self>
     */
    public function item(): Option
    {
        return Option::fromArraysValue($this->schema, 'items')->map(self::ofValue(...));
    }

    /**
     * The values it allows; none when it takes any.
     *
     * @return list<string>
     */
    public function values(): array
    {
        $allowed = array_filter($this->listOf('enum'), is_scalar(...));
        $texts = array_map(strval(...), $allowed);

        return array_values($texts);
    }

    /**
     * The shapes to choose from that hold fields of their own.
     *
     * @return list<self>
     */
    public function shapes(): array
    {
        return array_values(array_filter($this->choices(), static fn (self $choice): bool => $choice->fields() !== []));
    }

    /**
     * What picks the shape: the one value a field of it allows, or else the names of its fields.
     */
    public function label(): string
    {
        foreach ($this->fields() as $field) {
            $values = $field->values();

            if (count($values) === 1) {
                return $values[0];
            }
        }

        return implode(', ', array_keys($this->fields()));
    }

    /**
     * The types it takes, such as string and integer; those of each choice for one that gives plain choices.
     *
     * @return list<string>
     */
    public function types(): array
    {
        $written = $this->schema['type'] ?? [];
        $types = is_array($written) ? $written : [$written];

        foreach ($this->choices() as $choice) {
            array_push($types, ...$choice->types());
        }

        $filled = array_diff($types, [self::EMPTY]);
        $unique = array_unique($filled);

        return array_values($unique);
    }

    /**
     * Whether it holds a list.
     */
    public function isList(): bool
    {
        return $this->takes('array');
    }

    /**
     * Whether it holds an object.
     */
    public function isObject(): bool
    {
        return $this->takes('object');
    }

    /**
     * Whether it holds a number.
     */
    public function isNumber(): bool
    {
        return $this->takes('integer') || $this->takes('number');
    }

    /**
     * Whether it holds a yes or a no.
     */
    public function isSwitch(): bool
    {
        return $this->takes('boolean');
    }

    /**
     * The lowest number it takes; 1 for one without a limit.
     */
    public function lowest(): int
    {
        return $this->limitOf('minimum')->getOrElse(1);
    }

    /**
     * The limit with the keyword, such as maxLength; none when it has none.
     *
     * @param  string  $keyword
     * @return Option<int>
     */
    public function limitOf(string $keyword): Option
    {
        return Option::fromArraysValue($this->schema, $keyword)->filter(is_numeric(...))->map(intval(...));
    }

    /**
     * Whether the first type it takes is this one.
     */
    private function takes(string $type): bool
    {
        return array_first($this->types()) === $type;
    }

    /**
     * The one with fields among what it gives to choose from, such as a record beside a line of text; else itself.
     */
    public function withFields(): self
    {
        $filled = array_filter($this->choices(), static fn (self $choice): bool => $choice->fields() !== []);

        return Option::fromArraysValue(array_values($filled), 0)->getOrElse($this);
    }

    /**
     * What it gives to choose from.
     *
     * @return list<self>
     */
    private function choices(): array
    {
        return array_values(array_map(self::ofValue(...), [...$this->listOf('anyOf'), ...$this->listOf('oneOf')]));
    }

    /**
     * The schema a value holds; an empty one for what is none.
     */
    private static function ofValue(mixed $value): self
    {
        return new self((array) $value);
    }

    /**
     * What stands under the keyword, as an array; empty when nothing does.
     *
     * @param  string  $keyword
     * @return array<array-key, mixed>
     */
    private function listOf(string $keyword): array
    {
        return (array) ($this->schema[$keyword] ?? []);
    }
}
