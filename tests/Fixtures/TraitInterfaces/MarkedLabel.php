<?php

declare(strict_types=1);

namespace Tests\Fixtures\TraitInterfaces;

/** @phpstan-require-implements Labelled */
trait MarkedLabel
{
    public function label(): string
    {
        return static::class;
    }
}
