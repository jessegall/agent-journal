<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use App\Engine\Shell\Contracts\ProcessLauncher;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Override;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\EventPlayer;
use Tests\Hooks\EventRecording;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\QuietProcessLauncher;

#[TestSubject(EventPlayer::class)]
final class EventPlayerTest extends EngineTestCase
{
    private const string RECORDING = 'Fixtures/EventPlay/recording.jsonl';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(ProcessLauncher::class, new QuietProcessLauncher());
    }

    public function test_a_later_step_uses_the_record_an_earlier_one_made(): void
    {
        $played = $this->play();

        $this->assertSame(5, $played['steps']);
        $this->assertSame(TaskStatus::Completed, Task::query()->sole()->status);
        $this->assertSame([], $played['failures']['refused']);
        $this->assertSame([], $played['failures']['unplayable']);
    }

    public function test_a_step_that_is_refused_or_whose_record_is_gone_is_named_and_the_run_goes_on(): void
    {
        $failures = $this->play()['failures'];

        $this->assertSame([1], array_values($failures['refusedAsRecorded']));
        $this->assertStringStartsWith('CreateFirstUserCommand: SetupClosed', array_key_first($failures['refusedAsRecorded']));
        $this->assertSame([1], array_values($failures['gone']));
        $this->assertStringStartsWith('UpdateTaskCommand: ModelNotFoundException', array_key_first($failures['gone']));
    }

    public function test_each_class_of_step_is_counted_with_its_queries_rows_and_table(): void
    {
        $counts = new WorkCounts();

        $heaviest = $this->play($counts)['heaviest'];
        $byClass = array_column($heaviest['queries'], null, 'class');
        $counted = $counts->take();

        $this->assertSame(2, $byClass['UpdateTaskCommand']['times']);
        $this->assertGreaterThan(0, $byClass['CreateTaskCommand']['queries']);
        $this->assertGreaterThan(0, $byClass['CreateTaskCommand']['rows']);
        $this->assertNotSame('', $byClass['CreateTaskCommand']['table']);
        $this->assertCount(3, $heaviest['rows']);
        $this->assertArrayHasKey(implode(WorkCounts::SEPARATOR, ['totals', 'rows given back']), $counted);
        $this->assertArrayHasKey(implode(WorkCounts::SEPARATOR, ['listeners', 'StaleCardMarker']), $counted);
    }

    /**
     * @return array<string, mixed>
     */
    private function play(WorkCounts $counts = new WorkCounts()): array
    {
        // A test runs its jobs at once, so there is no queue to take them from.
        $player = new EventPlayer($this->app, $counts, queues: []);

        return $player->play(EventRecording::fromFile(base_path('tests/'.self::RECORDING)));
    }
}
