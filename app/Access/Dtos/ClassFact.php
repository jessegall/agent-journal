<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Access\Contracts\Events\FactOrigin;
use App\Shell\Enums\ShellClass;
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
