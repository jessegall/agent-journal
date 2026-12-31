<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Enums\ProjectReadRefusal;

/**
 * Whose files are read: the project's own folder, or the copy of it one agent works in.
 */
final class FilesPlace extends JournalDto
{
    /**
     * @param  string  $projectId
     * @param  Option<string>  $agentActorId  the agent whose copy it is; none for the project's own folder
     * @param  Option<string>  $branch  the branch of a copy, when it has one
     */
    private function __construct(
        public readonly string $projectId,
        public readonly Option $agentActorId = new None(),
        public readonly Option $branch = new None(),
    ) {}

    /**
     * The project's own folder.
     */
    public static function ofProject(string $projectId): self
    {
        return new self($projectId);
    }

    /**
     * The copy of the project the agent works in.
     *
     * @param  string  $projectId
     * @param  string  $agentActorId
     * @param  Option<string>  $branch
     * @return self
     */
    public static function ofCopy(string $projectId, string $agentActorId, Option $branch): self
    {
        return new self($projectId, new Some($agentActorId), $branch);
    }

    /**
     * What names the place, another one for each copy.
     */
    public function key(): string
    {
        return $this->agentActorId
            ->map(fn (string $actorId): string => "{$this->projectId}:{$actorId}")
            ->getOrElse($this->projectId);
    }

    /**
     * The refusal for a machine that has the files and does not answer.
     */
    public function refusalWhileAway(): ProjectReadRefusal
    {
        if ($this->agentActorId->isDefined()) {
            return ProjectReadRefusal::CopyAway;
        }

        return ProjectReadRefusal::NotConnected;
    }
}
