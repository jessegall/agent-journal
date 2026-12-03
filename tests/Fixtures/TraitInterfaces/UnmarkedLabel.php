<?php

declare(strict_types=1);

namespace Tests\Fixtures\TraitInterfaces;

trait UnmarkedLabel
{
    public function label(): string
    {
        return static::class;
    }
}
