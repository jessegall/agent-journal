<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Options\Option;

/**
 * A user gave a project to a chat, when starting it or later.
 */
final readonly class ProjectGivenToChat implements ProjectEvent
{
    /**
     * @param  string  $projectId
     * @param  int  $number
     * @param  string  $inboxId
     * @param  string  $userId
     * @param  Option<string>  $repository  its address at that moment; none for a project without one
     */
    public function __construct(
        public string $projectId,
        public int $number,
        public string $inboxId,
        public string $userId,
        public Option $repository,
    ) {}
}
