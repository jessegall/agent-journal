<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\ReportRunModel\ReportRunModelCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Events\AgentModelReported;
use Domain\Core\Agents\Listeners\RecordRunModel;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordRunModel::class)]
final class RecordRunModelTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_terminal_shows_the_version_its_record_names_and_follows_a_change_halfway(): void
    {
        $agent = $this->terminalAgent();
        $run = $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $this->assertSame('Haiku', $this->labelOf($agent));

        $this->report($run, ['journal_answering_model' => 'claude-haiku-5-5-20271001']);

        $this->assertSame('Haiku 5.5', $this->labelOf($agent));

        $this->report($run, ['journal_answering_model' => 'claude-sonnet-6']);

        $this->assertSame('Sonnet 6', $this->labelOf($agent));
    }

    public function test_the_page_hears_of_a_model_only_when_it_changes(): void
    {
        $agent = $this->terminalAgent();
        $run = $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $heard = [];

        Event::listen(AgentModelReported::class, static function (AgentModelReported $event) use (&$heard): void {
            $heard[] = $event->model;
        });

        $this->report($run, ['journal_answering_model' => 'claude-haiku-5-5']);
        $this->report($run, ['journal_answering_model' => 'claude-haiku-5-5']);

        $this->assertSame(['claude-haiku-5-5'], $heard);
    }

    #[TestWith(['haiku'])]
    #[TestWith(['claude-next'])]
    public function test_a_name_without_a_version_keeps_the_chosen_word(string $reported): void
    {
        $agent = $this->terminalAgent();
        $run = $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $this->report($run, ['journal_answering_model' => $reported]);

        $this->assertSame('Haiku', $this->labelOf($agent));
    }

    public function test_another_choice_of_model_drops_the_version_of_the_one_before(): void
    {
        $agent = $this->terminalAgent();
        $run = $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $this->report($run, ['journal_answering_model' => 'claude-haiku-5-5']);

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(model: 'opus')));

        $this->assertSame('Opus', $this->labelOf($agent));
    }

    public function test_an_agent_the_journal_runs_shows_the_version_its_driver_named_and_agents_read_it(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Work'));
        $run = $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        $this->dispatch(new ReportRunModelCommand($run->id, 'gpt-6-luna'));

        $this->assertSame('Luna 6', $this->labelOf($agent));

        JournalServer::tool(IndexAgentsTool::class)->assertSee('"runningModel":"Luna 6"');
    }

    /**
     * Has the hook of the run come in with what the hook script adds.
     *
     * @param  DriverRun  $run
     * @param  array<string, mixed>  $payload
     */
    private function report(DriverRun $run, array $payload): void
    {
        $call = new HookCall('PostToolUse', $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ReceiveHookCallCommand($run->id, $call));
    }

    /**
     * What a screen calls the model of the agent now.
     */
    private function labelOf(AgentResource $agent): string
    {
        return Agent::query()->forActorIds([$agent->actorId()])->sole()->asResource()->modelLabel();
    }
}
