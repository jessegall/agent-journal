<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\VueAttribute;
use Tools\Refactoring\PHP\Support\SourceEdit;

/**
 * A component being worked out from the places its markup stands in: what it draws itself, what it is given and what it takes
 * in slots. Each step gives a new draft, so a part that cannot be shared leaves the draft before it as it was.
 */
final readonly class ComponentDraft
{
    /**
     * @param  list<ComponentValue>  $values
     * @param  list<ComponentSlot>  $slots
     * @param  list<SourceEdit>  $edits  the changes that turn the markup of the first place into the component's own
     * @param  int  $elementCount  the elements the component draws itself
     * @param  int  $classCount  the classes it puts on them
     * @param  list<list<VueAttribute>>  $occurrenceAttributes  what stays on the component's tag in each place
     */
    public function __construct(
        public array $values = [],
        public array $slots = [],
        public array $edits = [],
        public int $elementCount = 0,
        public int $classCount = 0,
        public array $occurrenceAttributes = [],
    ) {}

    /**
     * The mark that stands for the name of a value or a slot until every name is chosen.
     */
    public static function markOf(string $type, int $position): string
    {
        return "\x01{$type}{$position}\x02";
    }

    /**
     * The mark of the next value.
     */
    public function nextValueMark(): string
    {
        return self::markOf('value', count($this->values));
    }

    /**
     * The draft with the value, and the changes that put its mark in the markup when it has any.
     *
     * @param  ComponentValue  $value
     * @param  SourceEdit  ...$edits
     * @return self
     */
    public function withValue(ComponentValue $value, SourceEdit ...$edits): self
    {
        return $this->with(values: [...$this->values, $value], edits: [...$this->edits, ...$edits]);
    }

    /**
     * @param  ComponentSlot  $slot
     * @return self
     */
    public function withSlot(ComponentSlot $slot): self
    {
        [$start, $end] = $slot->ranges[0];
        $mark = self::markOf('slot', count($this->slots));
        $edit = SourceEdit::between($start, $end, $mark);

        return $this->with(slots: [...$this->slots, $slot], edits: [...$this->edits, $edit]);
    }

    /**
     * @param  SourceEdit  $edit
     * @return self
     */
    public function withEdit(SourceEdit $edit): self
    {
        return $this->with(edits: [...$this->edits, $edit]);
    }

    /**
     * The draft with one more element it draws, with that many classes.
     */
    public function withElement(int $classCount): self
    {
        return $this->with(elementCount: $this->elementCount + 1, classCount: $this->classCount + $classCount);
    }

    /**
     * @param  list<list<VueAttribute>>  $attributes
     * @return self
     */
    public function withOccurrenceAttributes(array $attributes): self
    {
        return $this->with(occurrenceAttributes: $attributes);
    }

    /**
     * The values of one role.
     *
     * @param  string  $role
     * @return list<ComponentValue>
     */
    public function valuesOf(string $role): array
    {
        return array_values(array_filter($this->values, static fn (ComponentValue $value): bool => $value->role === $role));
    }

    /**
     * @param  mixed  ...$changes
     * @return self
     */
    private function with(mixed ...$changes): self
    {
        return new self(...[...get_object_vars($this), ...$changes]);
    }
}
