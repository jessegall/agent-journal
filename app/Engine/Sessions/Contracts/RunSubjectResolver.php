<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * Gives the subject a driver run is about from the inbox it works for.
 */
interface RunSubjectResolver
{
    /**
     * The subject of a run that works for the inbox.
     */
    public function subjectOf(string $inboxId): string;
}
