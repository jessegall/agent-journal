<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Contracts;

use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\ProgramCall;

/**
 * Classifies the calls of one kind of program, such as shells, wrappers or git.
 */
interface CallClassifier
{
    /**
     * Whether this classifier reads calls of the call's program.
     */
    public function classifies(ProgramCall $call): bool;

    /**
     * What the call does.
     */
    public function classify(ProgramCall $call): SegmentClassification;
}
