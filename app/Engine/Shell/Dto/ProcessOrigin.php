<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

/**
 * Where a process came from: whose it is and what it is shown with, such as the inbox its run works in.
 */
final readonly class ProcessOrigin
{
    public function __construct(public string $actorId, public string $subject) {}
}
