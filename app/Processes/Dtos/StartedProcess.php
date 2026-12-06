<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A started process: the number of its output, and a notice for the agent when its line was changed before it ran.
 */
final class StartedProcess extends Dto
{
    public function __construct(
        public readonly int $output,
        public readonly string|null $notice = null,
    ) {}
}
