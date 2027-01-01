<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\MarkAgentChange\MarkAgentChangeCommand;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Enums\AgentChangeState;
use Domain\Core\Agents\Events\BriefCompleted;

/**
 * Says in the chat of the work that the child agent filed its record, which is all of its report.
 */
final readonly class ShowCompletedBrief
{
    public function __construct(
        private ActorNameReader $names,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Puts the line at the end of the chat.
     */
    public function handle(BriefCompleted $completed): void
    {
        $change = AgentChangeData::from([
            'text' => __('chat.brief.reported_hidden'),
            'state' => AgentChangeState::Ready,
            'reportedRecord' => $completed->record->toText(),
            'reporter' => $this->names->nameOf($completed->childActorId),
        ]);

        $command = new MarkAgentChangeCommand($completed->inboxId, $change);

        $this->current->actingAs($completed->childActorId, fn (): mixed => $this->commands->dispatch($command));
    }
}
