<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataClasses\Data;

use Spatie\LaravelData\Dto;

/**
 * A value in a Data folder that extends Dto: the data classes test passes it.
 */
final class LabelDto extends Dto
{
    public function __construct(public readonly string $text) {}
}
