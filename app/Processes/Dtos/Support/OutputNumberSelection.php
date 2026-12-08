<?php

declare(strict_types=1);

namespace App\Processes\Dtos\Support;

/**
 * The process output a caller asks for, by its number.
 */
final readonly class OutputNumberSelection
{
    public function __construct(public int $number) {}
}
