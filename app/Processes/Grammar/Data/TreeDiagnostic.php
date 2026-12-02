<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Data;

use App\Agents\Data\AgentText;
use Spatie\LaravelData\Dto;

/**
 * Where and why a line did not read as a complete tree: a byte position and a reason in plain words.
 */
final class TreeDiagnostic extends Dto
{
    public function __construct(
        public readonly int $position,
        public readonly AgentText $reason,
    ) {}
}
