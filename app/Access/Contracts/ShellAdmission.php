<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Access\Dtos\AccessAdmissionResult;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Enums\ShellDialect;

/**
 * Decides a whole shell line for the calling actor before anything starts: every part must be known, permitted, timed
 * and, for a test, check or build, backed by its approved proven reader. The same request key returns the same
 * admission.
 */
interface ShellAdmission
{
    /**
     * Parses and judges a shell line an agent asked to run, and says whether it may run, and how, under the request
     * key.
     */
    public function admit(
        string $line,
        ShellDialect $dialect,
        ExecutionContext $context,
        string $requestKey,
    ): AccessAdmissionResult;
}
