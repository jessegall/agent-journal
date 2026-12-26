<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Shell\Comparing\HookProgram;
use App\Engine\Shell\Comparing\LineReadingWriter;
use App\Engine\Shell\Comparing\ReadingCounter;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Has the program for hooks read a command that PHP read, and logs in which values the two differ.
 */
#[DisplayOnly]
final readonly class CompareReading implements Job, ShouldQueue
{
    /**
     * @param  string  $hookId  the id of the hook call that requested the command
     * @param  string  $command
     */
    public function __construct(public string $hookId, public string $command) {}

    /**
     * Compares the two readings. The log names the shape of the command, which holds none of its values.
     */
    public function handle(
        LineReadingWriter $writer,
        HookProgram $program,
        ReadingCounter $counter,
        SegmentShape $shapes,
    ): void {
        $question = $writer->questionOf($this->command, ShellDialect::Bash);
        $php = $writer->readingOf($question);

        $reading = $program->readingOf($question);
        $differences = $php->differencesFrom($reading);

        $counter->countCompared($php, $reading, $differences !== []);

        if ($differences !== []) {
            Log::warning('The program for hooks read a command otherwise than PHP.', [
                'hook' => $this->hookId,
                'shape' => $shapes->ofCommand($this->command),
                'differences' => $differences,
            ]);
        }
    }
}
