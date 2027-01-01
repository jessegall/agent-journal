<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteBriefPause;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\Models\AgentAssignment;
use Generator;

#[Handles(NoteBriefPauseCommand::class)]
final readonly class NoteBriefPauseHandler extends CommandHandler
{
    /**
     * Has each agent with a brief about the record look again at what it owes.
     *
     * @param  NoteBriefPauseCommand  $command
     * @return Generator<int, RequiredGoalsChanged>
     */
    public function handle(NoteBriefPauseCommand $command): Generator
    {
        $actorIds = AgentAssignment::query()->about($command->record)
            ->limit(QueryLimit::RECORD_LIMIT)
            ->pluck('child_actor_id')
            ->unique();

        foreach ($actorIds as $actorId) {
            yield new RequiredGoalsChanged($actorId);
        }
    }
}
