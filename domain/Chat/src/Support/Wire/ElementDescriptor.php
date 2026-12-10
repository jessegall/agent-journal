<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Enums\ElementType;

/**
 * How one element class goes on the wire: the literal type it is written as, its fields, and whether it holds children.
 *
 * @deprecated
 */
final readonly class ElementDescriptor
{
    /**
     * @param  class-string<DockElement>  $class
     * @param  list<ElementField>  $fields
     */
    public function __construct(public string $class, public ElementType $type, public array $fields) {}

    public function nodeName(): string
    {
        $words = str_replace('-', ' ', $this->type->value);
        $capitalised = ucwords($words);
        $name = str_replace(' ', '', $capitalised);

        return $name.'Node';
    }

    public function typeScript(): string
    {
        $fields = array_map(fn (ElementField $field) => "{$field->name()}: {$field->typeScript()}", $this->fields);
        $children = $this->type->isContainer() ? ['children: DockNode[]'] : [];

        return '{'.implode('; ', ["type: '{$this->type->value}'", 'key: string', ...$fields, ...$children]).'}';
    }
}
