<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Contracts;

/**
 * The copy of a project one agent works in, in the place its driver runs: on a user's machine or in a volume.
 */
interface AgentCopy
{
    /**
     * What keeps the copy. A loose file among those that may be lost is no reason.
     *
     * @param  list<string>  $lostFiles
     * @return list<CleanUpReason>
     */
    public function reasonsToKeep(array $lostFiles): array;

    /**
     * Removes the copy and its branch as they were when the reasons were read. One that changed since then stays.
     *
     * @param  list<string>  $lostFiles
     * @return void
     */
    public function remove(array $lostFiles): void;

    /**
     * Removes the copy and its branch with all that is in no other place.
     */
    public function removeByForce(): void;
}
