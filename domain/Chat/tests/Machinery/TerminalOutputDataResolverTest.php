<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessRun;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Http\Pages\Chat\Resolvers\TerminalOutputDataResolver;
use Domain\Chat\Http\Support\TerminalOccurrence;
use Domain\Chat\Tests\TestCase;
use Illuminate\Contracts\Encryption\Encrypter;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsMachinery(TerminalOutputDataResolver::class)]
final class TerminalOutputDataResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_partially_written_block_grows_under_the_same_identity(): void
    {
        $run = $this->runWithOutput();
        $seed = $this->read($run);
        $this->print($run, OutputStream::Stdout, 2, "\xAC\n");
        $next = $this->read($run, $seed->later);

        $this->assertSame($seed->fragments[0]->fragmentKey, $next->fragments[0]->fragmentKey);
        $this->assertSame("\xE2\x82\xAC\n", base64_decode($next->fragments[0]->bytesBase64));
        $this->assertSame(0, $next->fragments[0]->startByte);
        $this->assertSame(4, $next->fragments[0]->endByte);
        $this->assertSame(OutputStream::Stderr, $seed->fragments[1]->stream);
    }

    public function test_an_older_page_uses_the_block_before_the_tail(): void
    {
        $run = $this->runWithOutput();
        $this->print($run, OutputStream::Stdout, 2, str_repeat('a', 8192));
        $tail = $this->read($run);
        $before = $this->read($run, $tail->older);

        $this->assertSame(8192, $tail->fragments[0]->startByte);
        $this->assertSame(4096, $before->fragments[0]->startByte);
        $this->assertSame(8192, $before->fragments[0]->endByte);
    }

    private function runWithOutput(): ProcessRun
    {
        $run = $this->journal->owner()->agent('Builder')->actAs('Builder')
            ->processRun('Build', 'make')
            ->runningSegment('Build', new SegmentKey(1, 1, 'make'))
            ->processRunCalled('Build');

        $this->print($run, OutputStream::Stdout, 0, "\xE2");
        $this->print($run, OutputStream::Stdout, 1, "\x82");
        $this->print($run, OutputStream::Stderr, 0, "warn\n");

        return $run;
    }

    private function print(ProcessRun $run, OutputStream $stream, int $offset, string $text): void
    {
        $bytes = base64_encode($text);
        $this->journal->runAs(
            'Builder',
            new RecordRunChunkCommand(
                $run->id,
                node: 1,
                attempt: 1,
                operation: 'make',
                stream: $stream,
                offset: $offset,
                bytes: $bytes,
            ),
        );
    }

    private function read(ProcessRun $run, string|null $token = null): TerminalLinesPageData
    {
        $encryption = $this->app->make(Encrypter::class);
        $occurrence = new TerminalOccurrence('viewer', '/host', 'console', $run->id, null, null, 'scope');
        $scope = $occurrence->descriptor($encryption->encrypt($occurrence));
        $segment = $this->journal->segmentOf('Build', 1);

        return TerminalOutputDataResolver::forOccurrence(...[
            'occurrence' => $occurrence,
            'scope' => $scope,
            'segment' => $segment,
            'position' => $token === null ? null : $encryption->decrypt($token),
            'token' => $token,
            'requestId' => 1,
        ])->resolve();
    }
}
