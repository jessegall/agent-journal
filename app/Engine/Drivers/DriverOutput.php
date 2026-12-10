<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\DriverOutputType;

/**
 * One piece of a program's output: a text, or the end of a turn with its final text.
 */
final readonly class DriverOutput
{
    public function __construct(public DriverOutputType $type, public string $text) {}
}
