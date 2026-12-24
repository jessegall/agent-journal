<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Plugins\Dto\FindingTaskMark;

/**
 * Makes the tasks findings are given to an agent as, and reads which of them are still open. Without one, as with the
 * tasks switched off, no finding can be given.
 */
interface FindingTaskWriter
{
    /**
     * Makes a task of the actor who works now and gives back its id.
     *
     * @param  string  $title
     * @param  string  $brief
     * @param  string  $holderActorId
     * @param  string  $projectId
     * @return string
     */
    public function write(string $title, string $brief, string $holderActorId, string $projectId): string;

    /**
     * How each of the tasks that have not ended is shown, by its id.
     *
     * @param  list<string>  $taskIds
     * @return array<string, FindingTaskMark>
     */
    public function openMarks(array $taskIds): array;
}
