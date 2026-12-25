<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Commands\CleanUpSubagent\CleanUpSubagentCommand;
use Domain\Core\Agents\Data\CleanUpSubagentData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\States\LostCopyState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(LostCopyState::class)]
final class LostCopyStateTest extends EngineTestCase
{
    use SeedsAssignments;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_an_agent_whose_copy_was_removed_reads_it_once_with_its_next_prompt(): void
    {
        $agent = $this->agentActor();

        Event::dispatch(new AgentCopyMeasured($agent->actorId()));

        $this->assertStringContainsString(__('agents.prompts.copy_anew'), $this->contextOfPrompt($agent));
        $this->assertStringNotContainsString(__('agents.prompts.copy_anew'), $this->contextOfPrompt($agent));
    }

    public function test_an_agent_whose_copy_still_stands_reads_nothing_of_it(): void
    {
        $agent = $this->agentActor();

        Event::dispatch(new AgentCopyMeasured($agent->actorId(), new Some(2048)));

        $this->assertStringNotContainsString(__('agents.prompts.copy_anew'), $this->contextOfPrompt($agent));
    }

    #[TestWith([true, 1])]
    #[TestWith([false, 0])]
    public function test_the_agent_that_writes_to_it_again_hears_only_of_a_removed_copy(bool $isRemoved, int $notices): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->asActor(
            $parent,
            fn (): mixed => $this->dispatch(new CleanUpSubagentCommand($child->id, CleanUpSubagentData::new())),
        );

        if ($isRemoved) {
            Event::dispatch(new AgentCopyMeasured($child->actorId()));
        }

        $held = 0;
        $text = __('agents.prompts.subagent_copy_anew', ['name' => $child->name]);

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $notice) use (&$held, $parent, $text): void {
            $held += (int) ($notice->actorId === $parent->actorId() && $notice->text === $text);
        });

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'One route is missing.'));

        $this->assertSame($notices, $held);
    }

    /**
     * What the agent reads with a new prompt.
     */
    private function contextOfPrompt(Actor $agent): string
    {
        $prompt = new HookCall(
            'UserPromptSubmit',
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $prompt))->context->getOrElse('');
    }
}
