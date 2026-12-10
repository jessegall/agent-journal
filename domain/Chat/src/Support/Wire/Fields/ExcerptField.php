<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire\Fields;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Support\Wire\DestinationEncoder;

/**
 * A field holding a messages excerpt's messages, in order.
 *
 * @deprecated
 */
final readonly class ExcerptField implements ElementField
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
        return '{speaker: string; sentAt: string; preview: string}[]';
    }

    public function encode(DockElement $element, DestinationEncoder $destinations): mixed
    {
        return $element->{$this->name};
    }
}
