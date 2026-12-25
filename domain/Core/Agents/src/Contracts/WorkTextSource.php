<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * A domain that writes down what an agent has to do, such as the brief of a task. An agent may read the files such a text
 * names, also outside its own folder.
 */
interface WorkTextSource
{
    /**
     * What others wrote down there for the agent to do. What it wrote itself is left out.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function workTextsFor(string $actorId): array;
}
