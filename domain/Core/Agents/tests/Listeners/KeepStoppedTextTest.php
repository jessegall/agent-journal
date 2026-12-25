<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\WriteStoppedText;
use Domain\Core\Agents\Listeners\KeepStoppedText;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

/**
 * What becomes of the text an agent in a terminal still shows after its turn was stopped.
 */
#[ListenerTest(KeepStoppedText::class)]
final class KeepStoppedTextTest extends EngineTestCase
{
    use SeedsAssignments;

    private string $runId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->freezeSecond();

        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Work'));
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Story', members: [$user, $agent]);

        $this->runId = $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId,
                InboxSubject::of($inbox->id),
                DriverRun::hashOf('token'),
                TerminalDriver::class,
                DriverRunType::Terminal,
            ),
        )->id;

        $this->prompt();
    }

    public function test_what_still_comes_in_after_the_stop_stands_in_the_one_text_above_it(): void
    {
        $stoppedAt = now();

        $this->show('story', 0, 'Once upon a time.');
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->assertSame([], $this->bodies());

        $this->show('story', 1, ' There was a lamp.');
        $this->travel(5)->seconds();
        $this->writeStoppedText();

        $message = DB::table('messages')->sole();

        $this->assertSame('Once upon a time. There was a lamp.', $message->body);
        $this->assertTrue($stoppedAt->isAfter($message->created_at));

        $this->prompt();
        $this->assertCount(1, $this->bodies());
    }

    public function test_a_prompt_that_comes_sooner_has_it_written_first_and_the_next_turn_stays_whole(): void
    {
        $this->show('story', 0, 'Once upon a time.');
        $this->dispatch(new StopDriverRunCommand($this->runId));

        $this->travel(2)->seconds();
        $this->prompt();
        $this->assertSame(['Once upon a time.'], $this->bodies());

        $this->show('answer', 0, 'It is done.');
        $this->writeStoppedText();

        $origin = DriverRun::query()->findOrFail($this->runId)->origin();

        $this->assertSame(['Once upon a time.'], $this->bodies());
        $this->assertSame(['It is done.'], $this->app->make(RunTextLog::class)->textsOf($origin));
    }

    public function test_each_stopped_turn_of_a_terminal_is_told_apart_and_a_second_stop_of_one_is_not(): void
    {
        $turnIds = [];

        Event::listen(static function (DriverRunStopRequested $stop) use (&$turnIds): void {
            $turnIds[] = $stop->turnId->get();
        });

        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->prompt();
        $this->dispatch(new StopDriverRunCommand($this->runId));

        $this->assertSame($turnIds[0], $turnIds[1]);
        $this->assertNotSame($turnIds[0], $turnIds[2]);
    }

    /**
     * Has the terminal pass on the next lines of a text, as its display shows them.
     */
    private function show(string $textId, int $index, string $words): void
    {
        $origin = DriverRun::query()->findOrFail($this->runId)->origin();

        $this->app->make(RunTextLog::class)->add($origin, RunTextPieceData::new($textId, $index, $words));
    }

    /**
     * Has the driver report the next prompt, which starts a turn.
     */
    private function prompt(): void
    {
        $call = HookCall::ofHookType(HookType::PromptSubmitted);

        $this->dispatch(new RecordHookCallCommand($this->runId, $call, HookResponse::neutral()));
    }

    /**
     * Runs the job that waited since the stop.
     */
    private function writeStoppedText(): void
    {
        foreach (Queue::pushed(WriteStoppedText::class) as $job) {
            $this->app->call([$job, 'handle']);
        }
    }

    /**
     * @return list<string>
     */
    private function bodies(): array
    {
        return DB::table('messages')->orderBy('id')->pluck('body')->all();
    }
}
