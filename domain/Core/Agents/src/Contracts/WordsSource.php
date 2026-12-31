<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Gives where the words an agent holds came from, beside the messages it read.
 */
interface WordsSource
{
    /**
     * The subjects the writers of what the agent holds worked for; none for what a user wrote.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function subjectsHeldBy(string $actorId): array;
}
