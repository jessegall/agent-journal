<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What a command answered, carried out of the command transaction pipeline.
 *
 * @deprecated
 */
final class CommandOutcome extends Dto
{
    public function __construct(public readonly mixed $reply) {}
}
