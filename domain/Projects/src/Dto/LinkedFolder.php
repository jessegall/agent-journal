<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A folder of a project on a machine: the one a link confirmed, or a copy an agent works in there. Its key is another one
 * after each new link and for each copy, so what was opened for an earlier one never answers for this one.
 */
final class LinkedFolder extends JournalDto
{
    /**
     * @param  string  $projectId
     * @param  string  $linkKey
     * @param  Option<string>  $path  none for a copy, which only the terminal of its agent knows
     * @param  Option<string>  $agentActorId  the agent whose copy it is
     * @param  Option<string>  $branch  the branch of a copy, when it has one
     */
    private function __construct(
        public readonly string $projectId,
        public readonly string $linkKey,
        public readonly Option $path = new None(),
        public readonly Option $agentActorId = new None(),
        public readonly Option $branch = new None(),
    ) {}

    /**
     * The folder a link confirmed.
     */
    public static function at(string $projectId, string $linkKey, string $path): self
    {
        return new self($projectId, $linkKey, new Some($path));
    }

    /**
     * The copy the agent works in.
     *
     * @param  string  $projectId
     * @param  string  $copyKey
     * @param  string  $agentActorId
     * @param  Option<string>  $branch
     * @return self
     */
    public static function ofCopy(string $projectId, string $copyKey, string $agentActorId, Option $branch): self
    {
        return new self($projectId, $copyKey, agentActorId: new Some($agentActorId), branch: $branch);
    }

    /**
     * What a linked folder has to show to open this one: the key of the same link, or for a copy its project.
     */
    public function opener(): string
    {
        if ($this->agentActorId->isDefined()) {
            return $this->projectId;
        }

        return $this->linkKey;
    }

    /**
     * Whether this linked folder shows what opens another one.
     */
    public function shows(string $opener): bool
    {
        return in_array($opener, [$this->projectId, $this->linkKey], true);
    }
}
