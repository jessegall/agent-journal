<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\AutoAssignmentOutcome;
use App\Assignments\Commands\AssignRecordForCleanup\AssignRecordForCleanupCommand;
use App\Support\AssignmentResult;
use App\Support\AutoAssignmentFact;
use App\Support\AutoAssignmentKey;
use Closure;
use Generator;

interface AutoAssignmentWriter
{
    /**
     * Claims once against the locked configuration in the caller's repeatable-read transaction; the claim yields its
     * assignment command, and its caller drives the parts with yield from.
     *
     * @param  Closure(AutoAssignmentFact): Generator<int, AssignRecordForCleanupCommand, AssignmentResult,
     *     AutoAssignmentOutcome>  $claim
     * @return Generator<int, AssignRecordForCleanupCommand, AssignmentResult, AutoAssignmentOutcome>
     */
    public function claim(AutoAssignmentKey $key, Closure $claim): Generator;
}
