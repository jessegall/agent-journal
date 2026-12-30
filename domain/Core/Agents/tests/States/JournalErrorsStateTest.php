<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Settings\AppEnvironment;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Jobs\EndJournalErrorsQuiet;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Jobs\TellJournalErrors;
use Domain\Core\Agents\States\JournalErrorsState;
use Domain\Core\Agents\Support\JournalErrorTelling;
use Domain\Core\Agents\Tests\Support\WorksOnJournal;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalErrorsState::class)]
final class JournalErrorsStateTest extends EngineTestCase
{
    use WorksOnJournal;

    private Actor $worker;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        $this->app->forgetInstance(AppEnvironment::class);
        $this->freezeSecond();

        Queue::fake([TellJournalErrors::class, EndJournalErrorsQuiet::class, StartWithNotice::class]);

        $this->worker = $this->workerTalkingWith($this->actor());
    }

    public function test_an_agent_with_the_switch_off_hears_nothing(): void
    {
        $this->errors(3);

        Queue::assertNotPushed(TellJournalErrors::class);
    }

    public function test_ten_errors_in_a_minute_give_one_line_and_the_others_one_after_ten_minutes(): void
    {
        $this->switchErrors(true);

        foreach (range(1, 10) as $ignored) {
            $this->errors(1);
            $this->travel(6)->seconds();
        }

        $this->assertSame([1], $this->toldCounts());
        Queue::assertPushedTimes(EndJournalErrorsQuiet::class, 1);

        $this->travel(9)->minutes();
        $this->endQuiet();

        $this->assertSame([1, 9], $this->toldCounts());
    }

    public function test_nothing_is_told_after_ten_minutes_without_a_new_error(): void
    {
        $this->switchErrors(true);
        $this->errors(1);

        $this->travel(11)->minutes();

        // No end of the quiet time was queued, so nothing is left to tell anything.
        Queue::assertNotPushed(EndJournalErrorsQuiet::class);
        $this->assertSame([1], $this->toldCounts());
    }

    public function test_reading_the_log_counts_what_was_there_as_read_and_the_next_error_is_told_at_once(): void
    {
        $this->switchErrors(true);
        $this->errors(3);
        $this->tell();

        $this->readLog('mcp__journal__system_log_read');

        $this->assertStringNotContainsString('system_log_index', $this->toolContext());

        $this->travel(11)->minutes();
        $this->endQuiet();

        $this->assertSame([1], $this->toldCounts());

        $this->errors(1);

        $this->assertSame([1, 1], $this->toldCounts());
    }

    public function test_the_line_comes_at_the_next_tool_and_never_holds_the_error(): void
    {
        $this->switchErrors(true);
        $this->errors(1);
        $this->tell();

        $context = $this->toolContext();

        $this->assertStringContainsString(trans_choice('agents.prompts.journal_errors', 1), $context);
        $this->assertStringNotContainsString('It broke.', $context);
    }

    public function test_an_agent_at_rest_is_woken(): void
    {
        $this->switchErrors(true);
        $this->errors(1);
        $this->tell();

        Queue::assertPushedTimes(StartWithNotice::class, 1);
    }

    public function test_an_error_from_telling_the_agent_tells_it_nothing(): void
    {
        $this->switchErrors(true);

        $this->app->make(JournalErrorTelling::class)->during(fn () => $this->errors(1));

        Queue::assertNotPushed(TellJournalErrors::class);
    }

    public function test_a_warning_counts_only_when_it_says_that_something_could_not_work(): void
    {
        $this->switchErrors(true);

        $this->record(LogSeverity::Warning, '{"seconds":3}');

        Queue::assertNotPushed(TellJournalErrors::class);

        $this->record(LogSeverity::Warning, '{"couldNotWork":true}');

        $this->assertSame([1], $this->toldCounts());
    }

    public function test_switched_off_again_it_hears_nothing(): void
    {
        $this->switchErrors(true);
        $this->switchErrors(false);

        $this->errors(1);

        Queue::assertNotPushed(TellJournalErrors::class);
    }

    private function switchErrors(bool $isOn): void
    {
        $filters = AgentFilters::forActors($this->worker->actorId());
        $agent = $this->domain(AgentsApi::class)->findFirst($filters)->get();
        $data = SwitchAgentAbilitiesData::new(hearsJournalErrors: $isOn);

        $this->dispatch(new SwitchAgentAbilitiesCommand($agent->id, $data));
    }

    private function errors(int $count): void
    {
        foreach (range(1, $count) as $ignored) {
            $this->record(LogSeverity::Error);
        }
    }

    private function record(LogSeverity $severity, string|null $data = null): void
    {
        $entry = RecordSystemLogEntryData::new($severity, 'It broke.', data: $data);

        $this->dispatch(new RecordSystemLogEntryCommand($entry));
    }

    /**
     * How many errors each line that was queued tells of.
     *
     * @return list<int>
     */
    private function toldCounts(): array
    {
        return Queue::pushed(TellJournalErrors::class)->map(static fn (TellJournalErrors $job): int => $job->count)
            ->values()
            ->all();
    }

    /**
     * Holds the queued lines for the agent, as the worker would.
     */
    private function tell(): void
    {
        foreach (Queue::pushed(TellJournalErrors::class) as $job) {
            $this->app->call([$job, 'handle']);
        }
    }

    private function endQuiet(): void
    {
        $this->app->call([Queue::pushed(EndJournalErrorsQuiet::class)->first(), 'handle']);
    }

    private function readLog(string $tool): void
    {
        $this->listen('PostToolUse', $tool, ToolType::Journal);
    }

    private function toolContext(): string
    {
        return $this->listen('PreToolUse', 'Bash', ToolType::Shell);
    }

    private function listen(string $hook, string $tool, ToolType $type): string
    {
        $call = new HookCall(
            $hook,
            [],
            $type,
            toolName: new Some($tool),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($this->worker->actorId(), $call))->context->getOrElse('');
    }
}
