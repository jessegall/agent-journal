<?php

declare(strict_types=1);

namespace App\Bus\Data;

use Spatie\LaravelData\Data;

/**
 * What a command answered, carried out of the command transaction pipeline.
 */
final class CommandOutcome extends Data
{
    public function __construct(public readonly mixed $reply) {}
}
