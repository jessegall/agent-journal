<?php

declare(strict_types=1);

namespace Tests\Fixtures\PropertyAttributes;

final class BindingReader
{
    public function byName(object $command, array $properties): array
    {
        $values = [];

        foreach ($properties as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                $values[$property->name()] = $target->class;
            }
        }

        return $values;
    }

    public function byAttribute(object $command, array $properties): array
    {
        $values = [];

        foreach ($properties as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                $values[$target->parameterName()] = $target->targetIn($command);
            }
        }

        return $values;
    }
}
