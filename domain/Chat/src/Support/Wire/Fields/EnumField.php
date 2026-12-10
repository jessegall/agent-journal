<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire\Fields;

use BackedEnum;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Support\Wire\DestinationEncoder;

/**
 * A field holding one case of a closed enum, written as its value.
 *
 * @deprecated
 */
final readonly class EnumField implements ElementField
{
    /**
     * @param  class-string<BackedEnum>  $enum
     */
    private function __construct(private string $name, private string $enum, private bool $isOptional) {}

    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public static function named(string $name, string $enum): self
    {
        return new self($name, $enum, false);
    }

    /**
     * A field a element may leave out, null on the wire where it does.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    public static function optional(string $name, string $enum): self
    {
        return new self($name, $enum, true);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function typeScript(): string
    {
        $literals = array_map(fn (BackedEnum $case) => "'{$case->value}'", $this->enum::cases());
        $cases = implode(' | ', $literals);

        if ($this->isOptional()) {
            return "{$cases} | null";
        }

        return $cases;
    }

    public function encode(DockElement $element, DestinationEncoder $destinations): mixed
    {
        $value = $element->{$this->name};

        if ($this->isBackedEnum($value)) {
            return $value->value;
        }

        return null;
    }

    /**
     * @phpstan-assert-if-true BackedEnum $value
     *
     * @phpstan-assert-if-false !\BackedEnum $value
     */
    private function isBackedEnum(mixed $value): bool
    {
        return $value instanceof BackedEnum;
    }

    private function isOptional(): bool
    {
        return (bool) ($this->isOptional);
    }
}
