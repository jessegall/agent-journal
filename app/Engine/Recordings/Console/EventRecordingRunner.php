<?php

declare(strict_types=1);

namespace App\Engine\Recordings\Console;

use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\RecordedPrograms;
use App\Engine\Recordings\RecordingFile;
use App\Engine\Recordings\RecordingSwitch;
use App\Engine\Recordings\RecordingWriter;
use App\Engine\Settings\AppEnvironment;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Process\Factory;
use Override;

/**
 * Records every command and event of a journal in development for some minutes, in one file.
 */
final class EventRecordingRunner extends Command
{
    /**
     * The longest recording.
     */
    private const int MINUTES_LIMIT = 120;

    /**
     * The longest it waits for the programs to start anew, in seconds.
     */
    private const int START_SECONDS = 60;

    /**
     * The longest it waits for the chains that still run at the end, in seconds.
     */
    private const int FINISH_SECONDS = 10;

    /**
     * How much longer than the recording the programs may follow it, for both waits.
     */
    private const int GRACE_MINUTES = 2;

    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:record-events {--minutes=10}';

    /**
     * Whether a stop was requested, after which the recording ends early.
     */
    private bool $isStopping = false;

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.recordings.console.event_recording_runner.description'));
    }

    /**
     * Records until the time is over or a stop is requested.
     */
    public function handle(
        AppEnvironment $environment,
        RecordingSwitch $recordings,
        RecordedLines $lines,
        RecordedPrograms $programs,
        Filesystem $files,
        Factory $processes,
    ): int {
        $minutes = (int) $this->option('minutes');

        if (! $environment->isDevelopment()) {
            return $this->refuse('only_in_development');
        }

        if ($minutes < 1 || $minutes > self::MINUTES_LIMIT) {
            return $this->refuse('minutes', ['limit' => self::MINUTES_LIMIT]);
        }

        if ($recordings->running()->isDefined()) {
            return $this->refuse('already_running');
        }

        $file = RecordingFile::create($files);

        $this->warn(__('core.engine.recordings.console.event_recording_runner.private', ['path' => $file->path]));

        $this->trap([SIGTERM, SIGINT], $this->requestStop(...));

        $expected = $programs->all();
        $recording = $recordings->start($minutes + self::GRACE_MINUTES);
        $writer = new RecordingWriter($recording, $lines, $file);

        try {
            $this->restartPrograms($processes);
            $this->awaitPrograms($programs, $writer, $expected);

            $this->info(trans_choice('core.engine.recordings.console.event_recording_runner.started', $minutes));

            $writer->writeUntil(CarbonImmutable::now()->addMinutes($minutes), $this->isStopping(...));

            $cutOff = $writer->finish(CarbonImmutable::now()->addSeconds(self::FINISH_SECONDS));
        } finally {
            $recordings->end();

            $this->restartPrograms($processes);
        }

        foreach ($cutOff as $number => $class) {
            $this->warn(__('core.engine.recordings.console.event_recording_runner.cut_off', [
                'number' => $number,
                'step' => class_basename($class),
            ]));
        }

        $this->info(trans_choice('core.engine.recordings.console.event_recording_runner.ended', $writer->count(), [
            'path' => $file->path,
        ]));

        return self::SUCCESS;
    }

    /**
     * Waits until each program that ran before follows the recording, and leaves out what comes before that. One that
     * does not start anew in time, as it still works, is named; it takes part from its next start.
     *
     * @param  RecordedPrograms  $programs
     * @param  RecordingWriter  $writer
     * @param  list<string>  $expected
     */
    private function awaitPrograms(RecordedPrograms $programs, RecordingWriter $writer, array $expected): void
    {
        $deadline = CarbonImmutable::now()->addSeconds(self::START_SECONDS);

        $this->line(__('core.engine.recordings.console.event_recording_runner.starting'));

        do {
            $missing = $programs->missingIn($writer->recording, $expected);

            if ($missing === []) {
                return;
            }

            $writer->skip();
        } while (! $this->isStopping && CarbonImmutable::now()->lessThan($deadline));

        foreach ($missing as $program) {
            $this->warn(__('core.engine.recordings.console.event_recording_runner.missing', ['program' => $program]));
        }

        // One that was killed never comes back; any other is noted again at its next start.
        $programs->forget($missing);
    }

    /**
     * Has the workers and the app start anew, as a program looks for a recording only when it starts.
     */
    private function restartPrograms(Factory $processes): void
    {
        $this->callSilently('queue:restart');

        $processes->newPendingProcess()->path(base_path())->run('php artisan octane:reload');
    }

    /**
     * Says why nothing is recorded.
     *
     * @param  string  $reason
     * @param  array<string, int>  $values
     * @return int
     */
    private function refuse(string $reason, array $values = []): int
    {
        $this->error(__("core.engine.recordings.console.event_recording_runner.{$reason}", $values));

        return self::FAILURE;
    }

    /**
     * Whether a stop was requested.
     */
    private function isStopping(): bool
    {
        return $this->isStopping;
    }

    /**
     * Ends the recording after the line that is written.
     */
    private function requestStop(): void
    {
        $this->isStopping = true;
    }
}
