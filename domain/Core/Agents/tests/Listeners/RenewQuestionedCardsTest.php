<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Lines\Enums\Action;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Models\ToolCard;
use Domain\Core\Agents\Listeners\RenewQuestionedCards;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewQuestionedCards::class)]
final class RenewQuestionedCardsTest extends EngineTestCase
{
    use SeedsAccounts;

    #[WritesRecords('rules written before the answer, without the run they would come from')]
    public function test_an_answer_renews_the_rules_of_every_agent_with_the_question_and_of_no_other(): void
    {
        $asked = $this->agentActor();
        $answering = $this->agentActor();
        $unasked = $this->agentActor();

        $this->runUnknown('zork --fast build/out', $asked);

        foreach ([$asked, $unasked] as $agent) {
            ToolCard::create($agent, new ToolCardData('run-1', []));
        }

        $data = LearnShellClassificationData::new('zork --fast build/out', [Action::Read]);

        $this->asActor($answering, fn () => $this->dispatch(new LearnShellClassificationCommand($data)));

        // Neither agent works, so rules that are written anew are none at all.
        $this->assertTrue(ToolCard::query()->forActor($asked)->doesntExist());
        $this->assertTrue(ToolCard::query()->forActor($unasked)->exists());
    }

    /**
     * Has the agent run a command the journal cannot classify, so it is asked what that does.
     */
    private function runUnknown(string $command, Actor $agent): void
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested('toolu_1', $command)),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
