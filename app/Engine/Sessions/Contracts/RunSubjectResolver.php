<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * Gives the subject a driver run is about from the chat it works in.
 */
interface RunSubjectResolver
{
    /**
     * The subject of a run that works in the chat of the inbox.
     */
    public function subjectOf(string $inboxId): string;
}
