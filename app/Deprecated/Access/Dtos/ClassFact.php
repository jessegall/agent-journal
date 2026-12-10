<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Contracts\Events\FactOrigin;
use App\Deprecated\Shell\Enums\ShellClass;
use Spatie\LaravelData\Dto;

/**
 * One class a node of the tree carries, with where that knowledge came from and why.
 *
 * @deprecated
 */
final class ClassFact extends Dto
{
    public function __construct(
        public readonly ShellClass $class,
        public readonly int $node,
        public readonly FactOrigin $origin,
        public readonly string $reason,
    ) {}
}
