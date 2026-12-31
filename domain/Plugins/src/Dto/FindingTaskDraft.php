<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * A task of findings as it is to be made: what it says, who gets it and in which project.
 */
final readonly class FindingTaskDraft
{
    public function __construct(
        public string $title,
        public string $brief,
        public string $holderActorId,
        public string $projectId,
    ) {}
}
