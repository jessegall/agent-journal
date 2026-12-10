<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Contracts;

use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Dtos\SegmentClassification;

/**
 * The trusted extension seam for a program too complex for a declarative rule, such as an interpreter: it classifies
 * one segment of that program itself, reporting what it cannot place as unresolved facts.
 *
 * @deprecated
 */
interface ProgramClassifier
{
    /**
     * Whether this classifier knows what the program does.
     */
    public function classifies(ProgramIdentity $program): bool;

    /**
     * @param  list<Word>  $words  the command's words, the program first
     */
    public function classify(
        array $words,
        int $node,
        ProgramIdentity $program,
        ExecutionContext $context,
    ): SegmentClassification;
}
