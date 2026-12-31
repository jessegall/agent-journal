<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Recordings\RecordingFile;
use App\Engine\Recordings\RecordingWriter;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\MemoryRecordedLines;
use Tests\Support\Journal\RecordedRun;

#[TestSubject(RecordingWriter::class)]
final class RecordingWriterTest extends EngineTestCase
{
    private RecordingFile $file;

    /**
     * What another program does at each wait, by the number of the wait.
     *
     * @var array<int, list<RecordedMessageData>>
     */
    private array $later = [];

    private int $waits = 0;

    private MemoryRecordedLines $lines;

    private RecordingWriter $writer;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();

        $this->app->useStoragePath(sys_get_temp_dir().'/recordings-'.uniqid());

        $files = new Filesystem();

        $this->beforeApplicationDestroyed(static fn () => $files->deleteDirectory(storage_path()));

        $this->file = RecordingFile::create($files);

        $this->lines = new MemoryRecordedLines(function (): void {
            $this->waits++;

            $this->add(...$this->later[$this->waits] ?? []);
        });

        $recording = new Recording('test', CarbonImmutable::now()->addHour());

        $this->writer = new RecordingWriter($recording, $this->lines, $this->file);
    }

    public function test_a_chain_that_goes_on_in_a_job_is_finished_after_the_end_and_no_new_one_starts(): void
    {
        $this->add(self::line('Hook'), self::progress(RecordedType::JobQueued, 1, 'job'));
        $this->add(self::progress(RecordedType::StepEnded, 1));

        $this->later[4] = [self::line('A new step'), self::line('Message', new Some(1))];
        $this->later[5] = [self::progress(RecordedType::JobEnded, 1, 'job')];

        $this->writeSeconds(2);

        $cutOff = $this->writer->finish(CarbonImmutable::now()->addSeconds(10));

        $this->assertSame([], $cutOff);
        $this->assertSame(['Hook', 'Message'], $this->writtenClasses());
        $this->assertSame(5, $this->waits);
        $this->assertSame([], RecordedRun::fromFile($this->file->path)->cutOff);
    }

    public function test_a_chain_that_does_not_end_in_time_is_named_in_the_last_line(): void
    {
        $this->add(self::line('Whole'), self::progress(RecordedType::StepEnded, 1), self::line('Endless'));

        $this->writeSeconds(1);

        $before = CarbonImmutable::now();

        $this->assertSame([2 => 'Endless'], $this->writer->finish($before->addSeconds(10)));
        $this->assertSame([2], RecordedRun::fromFile($this->file->path)->cutOff);
        $this->assertSame(10, (int) $before->diffInSeconds(CarbonImmutable::now()));
    }

    public function test_a_job_for_much_later_is_named_and_not_waited_for(): void
    {
        $this->add(self::line('Reminder'), self::progress(RecordedType::JobQueued, 1, 'job', 3600));
        $this->add(self::progress(RecordedType::StepEnded, 1));

        $this->writeSeconds(1);

        $waits = $this->waits;

        $this->assertSame([1 => 'Reminder'], $this->writer->finish(CarbonImmutable::now()->addSeconds(10)));
        $this->assertSame($waits, $this->waits);
    }

    public function test_what_follows_from_a_line_that_was_left_out_is_left_out_too(): void
    {
        $this->add(self::line('Too early'));

        $this->writer->skip();

        $this->add(self::line('Message', new Some(1)), self::line('In time'));

        $this->writeSeconds(1);

        $this->assertSame(['In time'], $this->writtenClasses());
        $this->assertSame(1, $this->writer->count());
    }

    /**
     * @return void
     */
    private function add(RecordedMessageData ...$lines): void
    {
        foreach ($lines as $line) {
            $this->lines->add('test', $line);
        }
    }

    /**
     * @return void
     */
    private function writeSeconds(int $seconds): void
    {
        $this->writer->writeUntil(CarbonImmutable::now()->addSeconds($seconds), static fn (): bool => false);
    }

    /**
     * @return list<string>
     */
    private function writtenClasses(): array
    {
        return array_column(RecordedRun::fromFile($this->file->path)->lines, 'class');
    }

    /**
     * @param  string  $class
     * @param  Option<int>  $cause
     * @return RecordedMessageData
     */
    private static function line(string $class, Option $cause = new None()): RecordedMessageData
    {
        return new RecordedMessageData(
            0,
            CarbonImmutable::now(),
            RecordedType::Command,
            $class,
            [],
            $cause,
        );
    }

    /**
     * @return RecordedMessageData
     */
    private static function progress(
        RecordedType $type,
        int $cause,
        string $jobId = '',
        int $delay = 0,
    ): RecordedMessageData {
        return RecordedMessageData::progress($type, 'Job', $cause, $jobId, $delay);
    }
}
