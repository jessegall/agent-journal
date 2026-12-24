<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController;
use Domain\Terminals\Http\Controllers\WakeTerminalDriverController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\SettingsLineWriter;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SettingsLineWriter::class)]
final class SettingsLineWriterTest extends EngineTestCase
{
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

    public function test_only_a_waiter_whose_display_types_settings_gets_the_line(): void
    {
        $run = $this->startedClaudeChat();

        $this->recordUse($run);
        $this->choose($run, UpdateAgentData::new(effort: 'high'));

        $this->withToken('a-terminal-token')
            ->withHeader(TakeTerminalProcessWorkController::WAKE_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $this->withHeader(TakeTerminalProcessWorkController::SETTINGS_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('line', '/effort high')
            ->assertHeader(TakeTerminalProcessWorkController::POLL_HEADER, 'yes')
            ->assertHeader(
                WakeTerminalDriverController::DELIVERY_METHOD_HEADER,
                WakeTerminalDriverController::SETTINGS_WAY,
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
        $started = DriverRun::query()->findOrFail($run->id);

        return [...$this->app->make(SettingsLineWriter::class)->takeFor($started)];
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
