<?php

declare(strict_types=1);

namespace App\CommandRules\Data;

use App\Agents\Data\AgentText;
use App\CommandRules\Enums\UnresolvedType;
use Spatie\LaravelData\Dto;

/**
 * Something about a node the classifier could not place, which keeps the command unknown.
 */
final class UnresolvedFact extends Dto
{
    public function __construct(
        public readonly UnresolvedType $type,
        public readonly int $node,
        public readonly AgentText $reason,
    ) {}
}
