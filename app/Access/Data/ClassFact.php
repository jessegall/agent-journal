<?php

declare(strict_types=1);

namespace App\Access\Data;

use App\Access\Contracts\Events\FactOrigin;
use App\CommandRules\Enums\CommandClass;
use Spatie\LaravelData\Dto;

/**
 * One class a node of the tree carries, with where that knowledge came from and why.
 */
final class ClassFact extends Dto
{
    public function __construct(
        public readonly CommandClass $class,
        public readonly int $node,
        public readonly FactOrigin $origin,
        public readonly string $reason,
    ) {}
}
