<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\Option;

/**
 * One object or list of a document from outside, whose shape nobody guarantees. Each read gives the value only when it is
 * there and of the type read.
 */
final readonly class SpecificationNode
{
    /**
     * @param  array<array-key, mixed>  $values
     */
    private function __construct(private array $values) {}

    /**
     * The node of the value; empty for a value that is no object or list.
     *
     * @param  mixed  $value
     * @return self
     */
    public static function of(mixed $value): self
    {
        if (! is_array($value)) {
            return new self([]);
        }

        return new self($value);
    }

    /**
     * Everything in the node as it stands.
     *
     * @return array<array-key, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * The texts in the node.
     *
     * @return list<string>
     */
    public function texts(): array
    {
        return array_values(array_filter($this->values, is_string(...)));
    }

    /**
     * Every value in the node as a node, by its name.
     *
     * @return array<array-key, self>
     */
    public function nodes(): array
    {
        return array_map(self::of(...), $this->values);
    }

    /**
     * The value with the name as a node; empty when it is missing.
     *
     * @param  string  $name
     * @return self
     */
    public function node(string $name): self
    {
        return $this->child($name)->getOrElse(new self([]));
    }

    /**
     * The value with the name as a node; none when it is missing.
     *
     * @param  string  $name
     * @return Option<self>
     */
    public function child(string $name): Option
    {
        return $this->value($name)->map(self::of(...));
    }

    /**
     * The value with the name.
     *
     * @param  string  $name
     * @return Option<mixed>
     */
    public function value(string $name): Option
    {
        return Option::fromArraysValue($this->values, $name);
    }

    /**
     * The text with the name; none for a value of another type.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function string(string $name): Option
    {
        return $this->value($name)->filter(is_string(...));
    }

    /**
     * The node without the values of the names.
     *
     * @param  list<string>  $names
     * @return self
     */
    public function without(array $names): self
    {
        return new self(array_diff_key($this->values, array_flip($names)));
    }

    /**
     * Whether nothing is in the node.
     */
    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    /**
     * Whether the node has the name.
     */
    public function has(string $name): bool
    {
        return array_key_exists($name, $this->values);
    }

    /**
     * Whether the value with the name is exactly this one.
     */
    public function holds(string $name, mixed $value): bool
    {
        return $this->has($name) && $this->values[$name] === $value;
    }
}
