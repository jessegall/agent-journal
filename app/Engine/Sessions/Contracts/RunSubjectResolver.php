<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * Gives the subject of a driver run from the record it works for.
 */
interface RunSubjectResolver
{
    /**
     * The subject of a run that works for this record.
     */
    public function subjectOf(string $recordId): string;
}
