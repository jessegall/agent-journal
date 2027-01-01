<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\AppEnvironment;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\EndJournalErrorsQuiet;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\States\JournalErrorsState;
use Domain\Core\Agents\Support\JournalErrorTelling;
use Domain\Core\Agents\Tests\Support\WorksOnJournal;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalErrorsState::class)]
final class JournalErrorsStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use WorksOnJournal;

    private Actor $worker;

    /**
     * @var list<string>
     */
    private array $told = [];

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);

        $this->app->forgetInstance(AppEnvironment::class);

        $this->freezeSecond();

        Queue::fake([EndJournalErrorsQuiet::class, StartWithNotice::class]);

        Event::listen(AgentNoticeHeld::class, function (AgentNoticeHeld $held): void {
            if ($held->source === JournalErrorsState::SOURCE) {
                $this->told[] = $held->text;
            }
        });

        $this->worker = $this->workerTalkingWith($this->actor());
    }

    public function test_an_agent_with_the_switch_off_hears_nothing(): void
    {
        $this->errors(3);

        $this->assertSame([], $this->told);
    }

    public function test_ten_errors_in_a_minute_give_one_line_and_the_others_one_after_ten_minutes(): void
    {
        $this->switchErrors(true);

        foreach (range(1, 10) as $ignored) {
            $this->errors(1);

            $this->travel(6)->seconds();
        }

        $this->assertSame($this->linesOf(1), $this->told);
        Queue::assertPushedTimes(EndJournalErrorsQuiet::class, 1);

        $this->travel(9)->minutes();
        $this->endQuiet();

        $this->assertSame($this->linesOf(1, 9), $this->told);
    }

    public function test_nothing_is_told_after_ten_minutes_without_a_new_error(): void
    {
        $this->switchErrors(true);
        $this->errors(1);

        $this->travel(11)->minutes();

        // No end of the quiet time was queued, so nothing is left to tell anything.
        Queue::assertNotPushed(EndJournalErrorsQuiet::class);
        $this->assertSame($this->linesOf(1), $this->told);
    }

    public function test_reading_the_log_counts_what_was_there_as_read_and_the_next_error_is_told_at_once(): void
    {
        $this->switchErrors(true);
        $this->errors(3);
        $this->readLog('mcp__journal__system_log_read');

        $this->assertStringNotContainsString('system_log_index', $this->toolContext());

        $this->travel(11)->minutes();
        $this->endQuiet();

        $this->assertSame($this->linesOf(1), $this->told);

        $this->errors(1);

        $this->assertSame($this->linesOf(1, 1), $this->told);
    }

    public function test_the_line_comes_at_the_next_tool_and_never_holds_the_error(): void
    {
        $this->switchErrors(true);

        $this->errors(1);

        $context = $this->toolContext();

        $this->assertStringContainsString(trans_choice('agents.prompts.journal_errors', 1), $context);
        $this->assertStringNotContainsString('It broke.', $context);
    }

    public function test_an_agent_at_rest_is_woken(): void
    {
        $this->switchErrors(true);

        $this->errors(1);

        Queue::assertPushedTimes(StartWithNotice::class, 1);
    }

    public function test_an_error_from_telling_the_agent_tells_it_nothing(): void
    {
        $this->switchErrors(true);

        $this->app->make(JournalErrorTelling::class)->during(fn () => $this->errors(1));

        $this->assertSame([], $this->told);
    }

    public function test_a_warning_counts_only_when_it_says_that_something_could_not_work(): void
    {
        $this->switchErrors(true);

        $this->record(LogSeverity::Warning, '{"seconds":3}');

        $this->assertSame([], $this->told);

        $this->record(LogSeverity::Warning, '{"couldNotWork":true}');

        $this->assertSame($this->linesOf(1), $this->told);
    }

    public function test_switched_off_again_it_hears_nothing(): void
    {
        $this->switchErrors(true);
        $this->switchErrors(false);

        $this->errors(1);

        $this->assertSame([], $this->told);
    }

    public function test_an_error_reads_the_agents_that_hear_of_it_once_and_walks_only_those(): void
    {
        $this->switchErrors(true);

        $alone = $this->queriesOfError();

        foreach (range(1, 9) as $ignored) {
            $this->agentActor();
        }

        $this->travel(11)->minutes();

        $many = $this->queriesOfError();

        $this->assertCount(1, $this->queriesMatching($many, '"hears_journal_errors"'));
        $this->assertCount(
            count($this->queriesMatching($alone, '"actor_frames"')),
            $this->queriesMatching($many, '"actor_frames"'),
        );
    }

    /**
     * Every query one error makes.
     *
     * @return list<string>
     */
    private function queriesOfError(): array
    {
        return $this->questionsOf(fn () => $this->errors(1));
    }

    /**
     * The queries that name the word, such as a table.
     *
     * @param  list<string>  $queries
     * @param  string  $word
     * @return list<string>
     */
    private function queriesMatching(array $queries, string $word): array
    {
        return array_values(array_filter($queries, static fn (string $sql): bool => str_contains($sql, $word)));
    }

    /**
     * @param  bool  $isOn
     * @return void
     */
    private function switchErrors(bool $isOn): void
    {
        $filters = AgentFilters::forActors($this->worker->actorId());
        $agent = $this->domain(AgentsApi::class)->findFirst($filters)->get();
        $data = SwitchAgentAbilitiesData::new(hearsJournalErrors: $isOn);

        $this->dispatch(new SwitchAgentAbilitiesCommand($agent->id, $data));
    }

    /**
     * @param  int  $count
     * @return void
     */
    private function errors(int $count): void
    {
        foreach (range(1, $count) as $ignored) {
            $this->record(LogSeverity::Error);
        }
    }

    /**
     * @param  LogSeverity  $severity
     * @param  string|null  $data
     * @return void
     */
    private function record(LogSeverity $severity, string|null $data = null): void
    {
        $entry = RecordSystemLogEntryData::new($severity, 'It broke.', data: $data);

        $this->dispatch(new RecordSystemLogEntryCommand($entry));
    }

    /**
     * The line about each of these numbers of errors.
     *
     * @param  int  ...$counts
     * @return list<string>
     */
    private function linesOf(int ...$counts): array
    {
        return array_map(static fn (int $count): string => trans_choice('agents.prompts.journal_errors', $count), $counts);
    }

    /**
     * @return void
     */
    private function endQuiet(): void
    {
        $this->app->call([Queue::pushed(EndJournalErrorsQuiet::class)->first(), 'handle']);
    }

    /**
     * @param  string  $tool
     * @return void
     */
    private function readLog(string $tool): void
    {
        $this->listen('PostToolUse', $tool, ToolType::Journal);
    }

    /**
     * @return string
     */
    private function toolContext(): string
    {
        return $this->listen('PreToolUse', 'Bash', ToolType::Shell);
    }

    /**
     * @param  string  $hook
     * @param  string  $tool
     * @param  ToolType  $type
     * @return string
     */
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
