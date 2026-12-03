<?php

declare(strict_types=1);

namespace App\Bus\Data;

use Spatie\LaravelData\Dto;

/**
 * What a command answered, carried out of the command transaction pipeline.
 */
final class CommandOutcome extends Dto
{
    public function __construct(public readonly mixed $reply) {}
}
