<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\RecordUsedCompactWindow\RecordUsedCompactWindowCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Terminals\Enums\WaiterAction;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\SettingsLineWriter;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettingsLineWriter::class)]
final class SettingsLineWriterTest extends EngineTestCase
{
    use SeedsInbox;
    use StartsTerminalChats;

    public function test_a_chosen_model_is_typed_before_its_effort_and_each_only_once(): void
    {
        $run = $this->startedClaudeChat();

        $this->recordUse($run);

        $this->assertSame([], $this->linesFor($run));

        $this->choose($run, UpdateAgentData::new(model: 'opus', effort: 'high'));

        $this->assertSame(['/model opus'], $this->linesFor($run));
        $this->assertSame(['/effort high'], $this->linesFor($run));
        $this->assertSame([], $this->linesFor($run));
    }

    public function test_the_same_choice_is_typed_again_after_the_driver_ran_on_it(): void
    {
        $run = $this->startedClaudeChat();

        $this->recordUse($run);
        $this->choose($run, UpdateAgentData::new(effort: 'high'));

        $this->assertSame(['/effort high'], $this->linesFor($run));

        $this->recordUse($run);

        $this->assertSame([], $this->linesFor($run));

        $this->choose($run, UpdateAgentData::new(effort: 'low'));
        $this->recordUse($run);
        $this->choose($run, UpdateAgentData::new(effort: 'high'));

        $this->assertSame(['/effort high'], $this->linesFor($run));
    }

    public function test_a_choice_goes_back_to_what_the_driver_still_reports_after_another_was_typed(): void
    {
        $run = $this->startedClaudeChat();

        $this->choose($run, UpdateAgentData::new(model: 'sonnet', effort: 'low'));
        $this->recordUse($run);
        $this->choose($run, UpdateAgentData::new(effort: 'medium'));

        $this->assertSame(['/effort medium'], $this->linesFor($run));

        // The driver reports only at its next turn, so it still says low.
        $this->choose($run, UpdateAgentData::new(effort: 'low'));

        $this->assertSame(['/effort low'], $this->linesFor($run));
        $this->assertSame([], $this->linesFor($run));

        $this->choose($run, UpdateAgentData::new(model: 'opus'));

        $this->assertSame(['/model opus'], $this->linesFor($run));

        $this->choose($run, UpdateAgentData::new(model: 'sonnet'));

        $this->assertSame(['/model sonnet'], $this->linesFor($run));
    }

    public function test_a_choice_before_the_first_report_of_the_driver_is_typed_too(): void
    {
        $run = $this->startedClaudeChat();

        $this->assertSame([], $this->linesFor($run));

        $this->choose($run, UpdateAgentData::new(effort: 'high'));

        $this->assertSame(['/effort high'], $this->linesFor($run));
        $this->assertSame([], $this->linesFor($run));

        $this->choose($run, UpdateAgentData::new(model: 'opus'));

        $this->assertSame(['/model opus'], $this->linesFor($run));
        $this->assertSame(['/effort high'], $this->linesFor($run));
        $this->assertSame([], $this->linesFor($run));
    }

    public function test_a_chosen_window_is_typed_once_and_also_after_another_model_brought_its_own(): void
    {
        $run = $this->startedClaudeChat();

        $this->recordUse($run);
        $this->choose($run, UpdateAgentData::new(compactWindow: 600_000));

        // Before its first message the driver has not reported at which size it compacts.
        $this->assertSame(['/autocompact 600000'], $this->linesFor($run));

        foreach (range(1, 3) as $ignored) {
            $this->assertSame([], $this->linesFor($run));
        }

        $this->reportWindow($run, 600_000, isChosen: true);

        $this->assertSame([], $this->linesFor($run));

        $this->reportWindow($run, 0, isChosen: false);

        $this->assertSame(['/autocompact 600000'], $this->linesFor($run));

        $this->reportWindow($run, 600_000, isChosen: true);
        $this->choose($run, UpdateAgentData::new(compactWindow: 0));

        $this->assertSame(['/autocompact auto'], $this->linesFor($run));
    }

    public function test_a_change_of_the_parent_is_typed_in_a_terminal_without_a_size_of_its_own(): void
    {
        $run = $this->startedClaudeChat();
        $child = $this->agentOf($run);
        $parent = $this->dispatch(new CreateAgentCommand(
            $this->accountId(),
            CreateAgentData::new(driver: TerminalDriver::class, model: 'opus', effort: 'low'),
        ));
        $inbox = $this->openInbox('Work', [$parent, $child->asResource()]);
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));
        $this->recordUse($run);

        foreach ([600_000, 800_000] as $window) {
            $this->dispatch(new UpdateAgentCommand($parent->id, UpdateAgentData::new(compactWindow: $window)));

            $this->assertSame(["/autocompact {$window}"], $this->linesFor($run));
            $this->assertSame([], $this->linesFor($run));
        }
    }

    public function test_a_driver_at_work_gets_the_line_at_once(): void
    {
        $run = $this->startedClaudeChat();

        $this->recordUse($run);

        $prompt = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'Go on.'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($run->actorId, $prompt));
        $this->choose($run, UpdateAgentData::new(effort: 'high'));

        $this->withToken('a-terminal-token')
            ->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->withHeader(WaiterHeader::TakesSettings->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('line', '/effort high');
    }

    public function test_only_a_waiter_whose_display_types_settings_gets_the_line(): void
    {
        $run = $this->startedClaudeChat();

        $this->recordUse($run);
        $this->choose($run, UpdateAgentData::new(effort: 'high'));

        $this->withToken('a-terminal-token')
            ->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $this->withHeader(WaiterHeader::TakesSettings->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('line', '/effort high')
            ->assertHeader(WaiterHeader::PollSoon->value, 'yes')
            ->assertHeader(
                WaiterHeader::DeliveryMethod->value,
                WaiterAction::TypeSetting->value,
            );
    }

    /**
     * The lines to type now in the driver of the run.
     *
     * @param  DriverRunResource  $run
     * @return list<string>
     */
    private function linesFor(DriverRunResource $run): array
    {
        return [...$this->app->make(SettingsLineWriter::class)->takeFor($run->id)];
    }

    /**
     * Has the driver of the run go on with what was chosen for its agent.
     */
    private function recordUse(DriverRunResource $run): void
    {
        $agent = $this->agentOf($run);
        $inboxId = TerminalChat::query()->forRun($run->id)->sole()->inbox_id;

        $choice = UsedChoiceData::ofAgent($agent->asResource());

        $this->dispatch(new RecordUsedChoiceCommand($agent->id, $choice, $inboxId));
    }

    /**
     * Has the driver of the run report at which size it compacts.
     */
    private function reportWindow(DriverRunResource $run, int $window, bool $isChosen): void
    {
        $this->dispatch(new RecordUsedCompactWindowCommand($this->agentOf($run)->id, $window, $isChosen));
    }

    /**
     * Gives the agent of the run other settings, as its user does in the chat.
     */
    private function choose(DriverRunResource $run, UpdateAgentData $data): void
    {
        $this->dispatch(new UpdateAgentCommand($this->agentOf($run)->id, $data));
    }

    private function agentOf(DriverRunResource $run): Agent
    {
        return Agent::query()->forActorIds([$run->actorId])->sole();
    }
}
