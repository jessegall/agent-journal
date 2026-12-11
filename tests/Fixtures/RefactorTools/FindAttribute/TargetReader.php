<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FindAttribute;

final class TargetReader
{
    public function first(object $property): mixed
    {
        return $property->attributes(Target::class)->first();
    }

    public function all(object $property): mixed
    {
        return $property->attributes(Target::class);
    }

    public function found(object $property): mixed
    {
        return $property->findAttribute(Target::class);
    }
}
