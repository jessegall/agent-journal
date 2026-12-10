<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire\Fields;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Support\Cards\DockDestination;
use Domain\Chat\Support\Wire\DestinationEncoder;

/**
 * A field holding the page a element opens, or null when it opens none.
 *
 * @deprecated
 */
final readonly class DestinationField implements ElementField
{
    public function __construct(private string $name) {}

    public static function named(string $name): self
    {
        return new self($name);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function typeScript(): string
    {
        return 'DockLink | null';
    }

    public function encode(DockElement $element, DestinationEncoder $destinations): mixed
    {
        $value = $element->{$this->name};

        if ($this->isDockDestination($value)) {
            return $destinations->encode($value);
        }

        return null;
    }

    /** @phpstan-assert-if-true DockDestination $value */
    private function isDockDestination(mixed $value): bool
    {
        return $value instanceof DockDestination;
    }
}
