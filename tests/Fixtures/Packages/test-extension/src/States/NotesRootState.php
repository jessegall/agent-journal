<?php

declare(strict_types=1);

namespace Domain\TestExtension\States;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\RefusedCommandData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use Domain\Core\Agents\AgentActorType;
use Override;

/**
 * Holds pushes to main for the example extension's agents.
 */
#[State(AgentActorType::class, 'test-extension.notes', isRoot: true)]
final class NotesRootState extends ActorState implements ToolRuleSource
{
    /**
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $command = RefusedCommandData::from([
            'program' => 'git',
            'words' => ['push', '*', 'main'],
            'reason' => __('test_extension.prompts.push_main'),
        ]);

        return [ToolRuleData::refusedCommands([$command])];
    }
}
