<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * A value in a condition or a command's arguments: a literal, or a field path read from the script's objects.
 */
final readonly class Operand
{
    /**
     * @param  list<string>  $path
     */
    private function __construct(public mixed $literal, public array $path) {}

    /**
     * An operand that is the given value.
     */
    public static function literal(mixed $value): self
    {
        return new self($value, []);
    }

    /**
     * An operand that reads the field at the path.
     *
     * @param  list<string>  $path
     * @return self
     */
    public static function field(array $path): self
    {
        return new self(null, $path);
    }

    /**
     * Whether the operand reads a field.
     */
    public function isField(): bool
    {
        return $this->path !== [];
    }

    /**
     * The value in the objects; a path nothing holds reads as null.
     *
     * @param  array<string, mixed>  $objects
     * @return mixed
     */
    public function valueIn(array $objects): mixed
    {
        if (! $this->isField()) {
            return $this->literal;
        }

        $value = $objects;

        foreach ($this->path as $name) {
            $value = is_array($value) && array_key_exists($name, $value) ? $value[$name] : null;
        }

        return $value;
    }
}
