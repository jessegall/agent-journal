<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A complete reference a source recognized in the whole input, such as task 2241: the number it names and the
 * reference as the source writes it.
 *
 * @deprecated
 */
final class RecognizedReference extends Dto
{
    public function __construct(
        public readonly int $number,
        public readonly string $display,
    ) {}
}
