<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Hooks\EventRecording;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EventRecording::class)]
final class EventRecordingTest extends EngineTestCase
{
    private string $path;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->path = (string) tempnam(sys_get_temp_dir(), 'recording');
    }

    #[Override]
    protected function tearDown(): void
    {
        File::delete($this->path);

        parent::tearDown();
    }

    public function test_each_step_is_read_with_all_it_led_to(): void
    {
        $recording = $this->recordingOf([
            $this->line(1, 'First'),
            $this->line(2, 'Second'),
            $this->line(3, 'FollowsFirst', new Some(1)),
            $this->line(4, 'FollowsThat', new Some(3)),
        ]);

        [$first, $second] = $recording->steps();

        $this->assertSame(['First', 'FollowsFirst', 'FollowsThat'], $this->classesOf($recording, $first));
        $this->assertSame(['Second'], $this->classesOf($recording, $second));
    }

    public function test_a_try_the_bus_rolled_back_and_the_end_are_left_out(): void
    {
        $recording = $this->recordingOf([
            $this->line(1, 'Command'),
            $this->line(2, 'RolledBack', new Some(1)),
            $this->line(3, 'FollowsTheRolledBack', new Some(2)),
            RecordedMessageData::doneAgain('Command', new Some(1), 2, [2])->withNumber(4),
            $this->line(5, 'Kept', new Some(1)),
            RecordedMessageData::end(6, []),
        ]);

        [$step] = $recording->steps();

        $this->assertCount(1, $recording->steps());
        $this->assertSame(['Command', 'Kept'], $this->classesOf($recording, $step));
    }

    public function test_a_number_that_comes_again_means_the_line_that_came_last(): void
    {
        $repeated = [$this->line(1, 'Command'), $this->line(2, 'Event', new Some(1))];

        $recording = $this->recordingOf([...$repeated, ...$repeated]);

        $steps = $recording->steps();

        $this->assertCount(2, $steps);
        $this->assertSame(['Command', 'Event'], $this->classesOf($recording, $steps[1]));
    }

    /**
     * @param  list<RecordedMessageData>  $lines
     */
    private function recordingOf(array $lines): EventRecording
    {
        $texts = array_map(static fn (RecordedMessageData $line): string => $line->toJson()."\n", $lines);

        File::put($this->path, implode('', $texts));

        return EventRecording::fromFile($this->path);
    }

    /**
     * @param  Option<int>  $cause
     */
    private function line(int $number, string $class, Option $cause = new None()): RecordedMessageData
    {
        return new RecordedMessageData(
            $number,
            CarbonImmutable::now(),
            RecordedType::Command,
            $class,
            [],
            $cause,
        );
    }

    /**
     * @return list<string>
     */
    private function classesOf(EventRecording $recording, int $step): array
    {
        return array_column($recording->chainOf($step), 'class');
    }
}
