<?php

declare(strict_types=1);

namespace Tests\Plans;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartWithNoticeCommand::class)]
final class ApprovedPlanStartsAgentTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    /**
     * The programs an agent without a window runs, by provider and model.
     *
     * @return array<string, array{AccountProvider, string}>
     */
    public static function programs(): array
    {
        return [
            'print' => [new ClaudeAccountProvider(), 'haiku'],
            'exec' => [new CodexAccountProvider(), 'gpt-6-luna'],
        ];
    }

    #[DataProvider('programs')]
    public function test_approving_the_plan_of_an_agent_that_ended_its_turn_starts_it_once(
        AccountProvider $provider,
        string $model,
    ): void {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, provider: $provider, model: $model);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();
        $firstRunId = $chat->driver_run_id;

        $this->startsOf($parent);

        $data = CreatePlanData::new(title: 'Release', brief: 'Prepare the release.');
        $plan = $this->asActor($child->actor_id, fn () => $this->dispatch(new CreatePlanCommand($data)));

        $this->asActor($child->actor_id, fn () => $this->dispatch(
            new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval)),
        ));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        $starts = $this->startsOf($parent);

        $this->assertCount(1, $starts);
        $this->assertSame(strtolower($firstRunId), $starts[0]->previousRun);

        $notice = __('plans.prompts.approved', ['number' => $plan->number]);

        $this->assertStringContainsString($notice, $this->contextOfPrompt($child->actor_id));
    }

    #[DataProvider('programs')]
    public function test_a_start_that_cannot_happen_is_shown_on_the_agent_and_keeps_the_notice(
        AccountProvider $provider,
        string $model,
    ): void {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, provider: $provider, model: $model);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();

        $this->startsOf($parent);

        $data = CreatePlanData::new(title: 'Release', brief: 'Prepare the release.');
        $plan = $this->asActor($child->actor_id, fn () => $this->dispatch(new CreatePlanCommand($data)));

        $this->asActor($child->actor_id, fn () => $this->dispatch(
            new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval)),
        ));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new DisconnectTerminalChatCommand($parent->id));
        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        $this->assertSame([], $this->startsOf($parent));

        $this->assertSame(1, AgentStart::query()->forActorId($child->actor_id)
            ->withStatus(AgentStartStatus::Failed)->count());

        $this->assertContains($child->actor_id, $this->app->make(KnownFrameReader::class)
            ->allHoldersOf(HeldNoticesState::class));
    }

    /**
     * What the agent is given with the prompt that wakes it for news.
     */
    private function contextOfPrompt(string $actorId): string
    {
        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => JournalPrompt::of(__('agents.prompts.news_waiting'))],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->asActor($actorId, fn () => $this->dispatch(new ListenHookCommand($actorId, $call)))
            ->context->getOrElse('');
    }
}
