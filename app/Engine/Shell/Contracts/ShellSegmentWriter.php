<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

/**
 * Keeps the commands the journal starts itself, so that their reports are let in.
 */
interface ShellSegmentWriter
{
    /**
     * Keeps a command the journal starts as the one segment of a call of its own, with the hash of the token it reports
     * with. It counts as started once it reports so.
     */
    public function registerProcess(string $actorId, string $processId, string $command, string $token): void;
}
