<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataClasses\Values;

use Spatie\LaravelData\Dto;

/**
 * A Dto in a Values folder: the data classes test names it, as no Values folder is kept.
 */
final class OldLabel extends Dto
{
    public function __construct(public readonly string $text) {}
}
