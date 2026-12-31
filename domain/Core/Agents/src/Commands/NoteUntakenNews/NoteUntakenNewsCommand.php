<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteUntakenNews;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notes whether the agent of the actor is shown as taking none of its news; only the state that shows it sends it.
 *
 * @extends AgentCommand<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class NoteUntakenNewsCommand extends AgentCommand
{
    public function __construct(
        public string $actorId,
        public bool $isNewsUntaken,
    ) {}
}
