<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * A line a state yields for the program to read with the hook's answer.
 */
final readonly class ContextLine
{
    public function __construct(public string $text) {}
}
