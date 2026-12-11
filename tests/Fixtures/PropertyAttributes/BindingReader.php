<?php

declare(strict_types=1);

namespace Tests\Fixtures\PropertyAttributes;

final class BindingReader
{
    public function byName(object $command, array $properties): array
    {
        $values = [];

        foreach ($properties as $property) {
            foreach ($property->attributes(Target::class)->first() as $target) {
                $values[$property->name()] = $target->class;
            }
        }

        return $values;
    }

    public function byAttribute(object $command, array $properties): array
    {
        $values = [];

        foreach ($properties as $property) {
            foreach ($property->attributes(Target::class)->first() as $target) {
                $values[$target->parameterName()] = $target->targetIn($command);
            }
        }

        return $values;
    }
}
