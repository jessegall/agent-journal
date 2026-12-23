<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes\Concerns;

use App\Engine\Bus\Command;
use App\Engine\Reflection\ReflectedProperty;
use Illuminate\Support\Str;

/**
 * A command attribute handed the property it is written on: it reads that property's value from a command and names
 * the handle() parameter the value fills.
 */
trait AccessesCommandProperty
{
    /**
     * The property the attribute is written on, set when the reflector builds it.
     */
    public ReflectedProperty $property;

    /**
     * The attribute, knowing the property it is written on.
     *
     * @param  ReflectedProperty  $property
     * @return static
     */
    public function onProperty(ReflectedProperty $property): static
    {
        return clone ($this, ['property' => $property]);
    }

    /**
     * The name of the property the attribute is written on.
     */
    public function propertyName(): string
    {
        return $this->property->name();
    }

    /**
     * The handle() parameter the property fills: its name without the Id or Ids it ends in (recordId fills $record,
     * inboxIds fills $inboxes).
     */
    public function parameterName(): string
    {
        $name = $this->property->name();

        if (str_ends_with($name, 'Ids')) {
            return Str::plural(Str::chopEnd($name, 'Ids'));
        }

        return Str::chopEnd($name, 'Id');
    }

    /**
     * The ids the property holds in the command: one, a list of them, or none for an Option left out.
     *
     * @param  Command  $command
     * @return list<string>
     */
    private function idsIn(Command $command): array
    {
        $value = $this->valueIn($command);
        $values = is_iterable($value) ? [...$value] : [$value];

        return array_values(array_map(strval(...), $values));
    }

    /**
     * The value the property holds in the command.
     */
    private function valueIn(Command $command): mixed
    {
        return $this->property->readFrom($command);
    }
}
