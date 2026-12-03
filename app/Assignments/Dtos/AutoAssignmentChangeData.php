<?php

declare(strict_types=1);

namespace App\Assignments\Dtos;

use App\Assignments\AutoAssignmentChange;
use Spatie\LaravelData\Dto;

/**
 * What an auto-assignment command did: whether anything changed, and the revision it now has.
 */
final class AutoAssignmentChangeData extends Dto
{
    public function __construct(
        public readonly bool $hasChanged,
        public readonly int $revision,
    ) {}

    public static function of(AutoAssignmentChange $change): self
    {
        return new self($change->hasChanged, $change->revision);
    }
}
