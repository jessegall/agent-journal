<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartNextTask;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Resources\TaskResource;

/**
 * Starts the agent's next open task by itself, taking one nobody has when that is next; nothing while it has another
 * started. With an offer it starts the offered task only, as it was offered.
 *
 * @extends TaskCommand<Option<TaskResource>>
 */
final readonly class StartNextTaskCommand extends TaskCommand
{
    /**
     * @param  string  $actorId
     * @param  Option<GoalOffer>  $offer  what was chosen for the agent; none lets it take whichever is next
     */
    public function __construct(public string $actorId, public Option $offer = new None()) {}
}
