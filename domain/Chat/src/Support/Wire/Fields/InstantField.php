<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire\Fields;

use DateTimeInterface;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Support\Wire\DestinationEncoder;

/**
 * A field holding a moment, written in ISO 8601; an optional one is null where the element leaves it out.
 */
final readonly class InstantField implements ElementField
{
    private function __construct(private string $name, private bool $isOptional) {}

    public static function named(string $name): self
    {
        return new self($name, false);
    }

    public static function optional(string $name): self
    {
        return new self($name, true);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function typeScript(): string
    {
        if ($this->isOptional) {
            return 'string | null';
        }

        return 'string';
    }

    public function encode(DockElement $element, DestinationEncoder $destinations): mixed
    {
        $value = $element->{$this->name};

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        return null;
    }
}
