<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Reads;

use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use Domain\Chat\Data\RunInput;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Http\Loaders\TerminalOutputLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;

/**
 * An opened command of an agent's terminal shows the last lines it printed, to the owner who can see that agent.
 */
#[TestsRead(TerminalOutputLoader::class)]
final class TerminalOutputLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owner_reads_what_its_agents_command_printed(): void
    {
        $run = $this->journal->owner()->agent('Builder')->actAs('Builder')
            ->processRun('Count', 'seq 2')
            ->runningSegment('Count', new SegmentKey(1, 1, 'seq'))
            ->processRunCalled('Count');
        $this->journal->run(new RecordRunChunkCommand($run->id, 1, 1, 'seq', OutputStream::Stdout, 0, base64_encode("1\n2\n")));
        $this->journal->actAs('Owner');

        $printed = $this->read($run->id);

        $this->assertSame(['1', '2'], $printed->lines());
        $this->assertSame(ConsoleStream::Stdout, $printed->stream);
    }

    public function test_a_command_that_only_wrote_errors_shows_them(): void
    {
        $run = $this->journal->owner()->agent('Builder')->actAs('Builder')
            ->processRun('Python', 'python count.py')
            ->runningSegment('Python', new SegmentKey(1, 1, 'python'))
            ->processRunCalled('Python');
        $error = 'sh: python: not found';
        $missing = base64_encode("{$error}\n");
        $this->journal->run(new RecordRunChunkCommand($run->id, 1, 1, 'python', OutputStream::Stderr, 0, $missing));
        $this->journal->actAs('Owner');

        $printed = $this->read($run->id);

        $this->assertSame([$error], $printed->lines());
        $this->assertSame(ConsoleStream::Stderr, $printed->stream);
    }

    public function test_a_command_that_wrote_to_both_streams_shows_its_output_then_its_errors(): void
    {
        $run = $this->journal->owner()->agent('Builder')->actAs('Builder')
            ->processRun('Build', 'make')
            ->runningSegment('Build', new SegmentKey(1, 1, 'make'))
            ->processRunCalled('Build');
        $this->journal->run(new RecordRunChunkCommand($run->id, 1, 1, 'make', OutputStream::Stdout, 0, base64_encode("built\n")));
        $this->journal->run(new RecordRunChunkCommand($run->id, 1, 1, 'make', OutputStream::Stderr, 0, base64_encode("warned\n")));
        $this->journal->actAs('Owner');

        $printed = $this->read($run->id);

        $this->assertSame(['built', 'warned'], $printed->lines());
        $this->assertSame(ConsoleStream::Combined, $printed->stream);
    }

    private function read(string $runId): TerminalOutputData
    {
        return $this->app->make(TerminalOutputLoader::class)(RunInput::validateAndCreate(['runId' => $runId]));
    }
}
