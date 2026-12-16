<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

/**
 * The run a request came from: its id, its actor and the record it works for.
 */
final readonly class RunOrigin
{
    public function __construct(public string $runId, public string $actorId, public string $subject) {}
}
