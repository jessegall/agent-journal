<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Shell\Enums\UnresolvedType;
use Spatie\LaravelData\Dto;

/**
 * Something about a node the classifier could not place, which keeps the command unknown.
 *
 * @deprecated
 */
final class UnresolvedFact extends Dto
{
    public function __construct(
        public readonly UnresolvedType $type,
        public readonly int $node,
        public readonly AgentText $reason,
    ) {}
}
