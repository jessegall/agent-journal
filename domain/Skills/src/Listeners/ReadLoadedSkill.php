<?php

declare(strict_types=1);

namespace Domain\Skills\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Models\Skill;

/**
 * Counts a journal skill as read when the agent loads it with its driver's own tool.
 */
final readonly class ReadLoadedSkill
{
    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    /**
     * Reads the skill for the agent; nothing for a call that was refused, one of a subagent, or a skill of the project.
     */
    public function handle(HookCalled $call): void
    {
        if ($call->isSubagentTool || $call->decision->is(HookDecision::Deny)) {
            return;
        }

        foreach ($call->loadedSkill as $folder) {
            foreach (Skill::offeredQuery()->inFolders([$folder])->pluck('id') as $skillId) {
                $this->current->actingAs(
                    $call->actorId,
                    fn () => $this->commands->dispatch(new ReadSkillCommand($skillId)),
                );
            }
        }
    }
}
