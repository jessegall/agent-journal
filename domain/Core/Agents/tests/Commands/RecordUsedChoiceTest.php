<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Events\AgentChoiceTaken;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordUsedChoiceCommand::class)]
final class RecordUsedChoiceTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_only_a_choice_that_differs_from_the_one_before_is_news(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Agents'));
        $first = new UsedChoiceData($agent->accountId, 'codex', 'gpt-6-luna', 'low');
        $second = new UsedChoiceData($agent->accountId, 'codex', 'gpt-6-luna', 'high');

        $this->recordEvents();

        foreach ([$first, $first] as $choice) {
            $this->dispatch(new RecordUsedChoiceCommand($agent->id, $choice, 'a-chat'));
        }

        $this->assertNotRaised(AgentChoiceTaken::class);

        $this->dispatch(new RecordUsedChoiceCommand($agent->id, $second, 'a-chat'));

        $this->assertRaisedTimes(AgentChoiceTaken::class, 1);
        $this->assertSame('high', Agent::query()->findOrFail($agent->id)->used_choice->get()->effort);
    }
}
