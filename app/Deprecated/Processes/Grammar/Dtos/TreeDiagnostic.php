<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Dtos;

use App\Agents\Dtos\AgentText;
use Spatie\LaravelData\Dto;

/**
 * Where and why a line did not read as a complete tree: a byte position and a reason in plain words.
 *
 * @deprecated
 */
final class TreeDiagnostic extends Dto
{
    public function __construct(
        public readonly int $position,
        public readonly AgentText $reason,
    ) {}

    public static function at(int $position, AgentText $reason): self
    {
        return self::from(['position' => $position, 'reason' => $reason]);
    }
}
