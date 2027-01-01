<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use Override;

/**
 * A test state that lets every tool through, whatever the states below it say.
 */
#[State(Actor::class, 'boxes.note')]
final class BoxNoteState extends ActorState implements ToolRuleSource
{
    /**
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        return [ToolRuleData::allow(ToolConditionData::everyTool())];
    }
}
