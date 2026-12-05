<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire\Fields;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Support\Wire\DestinationEncoder;
use Spatie\LaravelData\Data;

/**
 * A field holding a value class, a list of them or nothing, sent as the value class sends itself.
 */
final readonly class DataField implements ElementField
{
    private function __construct(private string $name, private string $typeScript) {}

    public static function named(string $name, string $typeScript): self
    {
        return new self($name, $typeScript);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function typeScript(): string
    {
        return $this->typeScript;
    }

    public function encode(DockElement $element, DestinationEncoder $destinations): mixed
    {
        $value = $element->{$this->name};

        if ($value instanceof Data) {
            return $value->toArray();
        }

        if (is_array($value)) {
            $encoded = array_map(self::encoded(...), $value);

            return array_values($encoded);
        }

        return null;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function encoded(Data $item): array
    {
        return $item->toArray();
    }
}
