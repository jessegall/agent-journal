<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Processes\Contracts\StoredOutput;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Enums\ConsoleStream;

/**
 * The last lines a run printed, read from every stream its last part wrote, standard output before standard error; a
 * run with no part, or a part that wrote nothing, printed nothing.
 */
final readonly class RunTails
{
    /**
     * The streams in the order their lines are shown.
     */
    private const array STREAMS = [
        OutputStream::Stdout,
        OutputStream::Merged,
        OutputStream::Stderr,
    ];

    public function __construct(private StoredOutput $output) {}

    public function of(ProcessRun $run, int $lineLimit): TerminalOutputData
    {
        $last = $run->parts->sortBy(['syntax_node', 'attempt'])->last();

        if ($last === null) {
            return new TerminalOutputData($run->id, [], false, ConsoleStream::Stdout);
        }

        $written = $this->writtenStreams($last);
        $lines = [];
        $isTruncated = false;

        foreach ($written as $stream) {
            $tail = $this->output->tail($last, $stream, $lineLimit);

            $lines = [
                ...$lines,
                ...$this->linesOf($tail['text']),
            ];

            $isTruncated = $isTruncated || $tail['before'] > 0;
        }

        $shown = array_slice($lines, -$lineLimit);
        $isTruncated = $isTruncated || count($shown) < count($lines);

        return new TerminalOutputData($run->id, $shown, $isTruncated, $this->streamOf($written));
    }

    /**
     * The streams a part wrote anything to, in the order their lines are shown.
     *
     * @return list<OutputStream>
     */
    private function writtenStreams(PartRun $part): array
    {
        $written = [];

        foreach (self::STREAMS as $stream) {
            if ($part->committedLengthOf($stream) > 0) {
                $written[] = $stream;
            }
        }

        return $written;
    }

    /**
     * The one stream the lines came from, or combined when they came from more than one.
     *
     * @param  list<OutputStream>  $written
     */
    private function streamOf(array $written): ConsoleStream
    {
        if (count($written) === 1) {
            return ConsoleStream::of($written[0]);
        }

        if (count($written) === 0) {
            return ConsoleStream::Stdout;
        }

        return ConsoleStream::Combined;
    }

    /**
     * @return list<string>
     */
    private function linesOf(string $text): array
    {
        if ($text === '') {
            return [];
        }

        return explode("\n", $text);
    }
}
