<?php

declare(strict_types=1);

namespace App\Bus\Values;

/**
 * What a command answered, carried out of the command transaction pipeline.
 */
final readonly class CommandOutcome
{
    public function __construct(public mixed $reply) {}
}
