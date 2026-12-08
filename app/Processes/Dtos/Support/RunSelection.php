<?php

declare(strict_types=1);

namespace App\Processes\Dtos\Support;

/**
 * The process run a caller asks for, by its id.
 */
final readonly class RunSelection
{
    public function __construct(public string $runId) {}
}
