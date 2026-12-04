<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Reads;

use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Dtos\PartKey;
use App\Processes\Enums\OutputStream;
use Domain\Chat\Data\RunInput;
use Domain\Chat\Data\TerminalOutputData;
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
            ->runningPart('Count', new PartKey(1, 1, 'seq'))
            ->processRunCalled('Count');
        $this->journal->run(new RecordRunChunkCommand($run->id, 1, 1, 'seq', OutputStream::Stdout, 0, base64_encode("1\n2\n")));
        $this->journal->actAs('Owner');

        $printed = $this->read($run->id);

        $this->assertSame(['1', '2'], $printed->lines);
    }

    private function read(string $runId): TerminalOutputData
    {
        return $this->app->make(TerminalOutputLoader::class)(RunInput::validateAndCreate(['runId' => $runId]));
    }
}
