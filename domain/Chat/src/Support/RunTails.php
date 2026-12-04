<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Processes\Contracts\StoredOutput;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Data\EarlierOutputData;
use Domain\Chat\Data\LaterOutputData;
use Domain\Chat\Data\OutputBlockData;
use Domain\Chat\Data\StreamPositionData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Exceptions\DockSourceUnavailable;

/**
 * The lines a run printed, read from the streams its last part wrote, standard output before standard error: its
 * newest lines, a page of the lines before those a terminal shows, or the lines after them. A run with no part, or a
 * part that wrote nothing, printed nothing.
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

    /**
     * The newest lines a run printed, read from every stream its last part wrote.
     */
    public function of(ProcessRun $run, int $lineLimit): TerminalOutputData
    {
        $last = $run->parts->sortBy(['syntax_node', 'attempt'])->last();

        if ($last === null) {
            return new TerminalOutputData($run->id, [], ConsoleStream::Stdout, null, null);
        }

        $written = $this->writtenStreams($last);

        if ($written === []) {
            return new TerminalOutputData($run->id, [], ConsoleStream::Stdout, null, $this->laterOf($run, $last, self::STREAMS));
        }

        return $this->newest($run, $last, $written, $this->laterOf($run, $last, self::STREAMS), $lineLimit);
    }

    /**
     * The newest lines one stream of a part printed.
     */
    public function ofStream(ProcessRun $run, PartRun $part, OutputStream $stream, int $lineLimit): TerminalOutputData
    {
        return $this->newest($run, $part, [$stream], $this->laterOf($run, $part, [$stream]), $lineLimit);
    }

    /**
     * A page of the lines printed before those a terminal shows, at most this many.
     */
    public function before(ProcessRun $run, EarlierOutputData $earlier, int $lineLimit): TerminalOutputData
    {
        $part = $this->partOf($run, $earlier->partId);
        $page = $this->readBack($part, $earlier, $lineLimit);
        $stream = $this->streamOf($earlier->streams);

        return new TerminalOutputData($run->id, $page['blocks'], $stream, $page['earlier'], null);
    }

    /**
     * The lines printed after those a terminal shows, a block for each stream, with where the next read starts.
     */
    public function after(ProcessRun $run, LaterOutputData $later): TerminalOutputData
    {
        $part = $this->partOf($run, $later->partId);
        $blocks = [];
        $starts = [];
        $streams = [];

        foreach ($later->starts as $start) {
            $read = $this->output->linesFrom($part, $start->stream, $start->byte);
            $blocks[] = new OutputBlockData($start->stream, $this->linesOf($read['text']), $read['isLastLineOpen']);
            $starts[] = new StreamPositionData($start->stream, $read['next']);
            $streams[] = $start->stream;
        }

        $next = new LaterOutputData($run->id, $part->id, $starts);

        return new TerminalOutputData($run->id, $blocks, $this->streamOf($streams), null, $next);
    }

    /**
     * The newest lines of these streams of a part, read back from the end of the last of them, with where the newer
     * lines of the streams the terminal follows start.
     *
     * @param  non-empty-list<OutputStream>  $streams
     */
    private function newest(
        ProcessRun $run,
        PartRun $part,
        array $streams,
        LaterOutputData $later,
        int $lineLimit,
    ): TerminalOutputData {
        $lastStream = $streams[array_key_last($streams)];
        $end = new EarlierOutputData($run->id, $part->id, $streams, $part->committedLengthOf($lastStream));
        $page = $this->readBack($part, $end, $lineLimit);

        return new TerminalOutputData($run->id, $page['blocks'], $this->streamOf($streams), $page['earlier'], $later);
    }

    /**
     * The lines before a position, read back through the streams still to read until the limit or their start, and
     * where the reading stopped, or none once every stream was read to its start.
     *
     * @return array{blocks: list<OutputBlockData>, earlier: EarlierOutputData|null}
     */
    private function readBack(PartRun $part, EarlierOutputData $position, int $lineLimit): array
    {
        $streams = $position->streams;
        $before = $position->before;
        $blocks = [];
        $count = 0;

        while ($streams !== [] && $count < $lineLimit) {
            $stream = $streams[array_key_last($streams)];
            $page = $this->output->linesBefore($part, $stream, $before, $lineLimit - $count);
            $lines = $this->linesOf($page['text']);

            if ($lines !== []) {
                array_unshift($blocks, new OutputBlockData($stream, $lines, $this->isOpenAt($part, $stream, $before)));
                $count += count($lines);
            }

            $before = $page['before'];

            if ($before > 0) {
                break;
            }

            array_pop($streams);
            $before = $this->lengthOfLast($part, $streams);
        }

        return [
            'blocks' => $blocks,
            'earlier' => $this->earlierAt($position, $streams, $before),
        ];
    }

    /**
     * Whether lines read back from this byte end in a line still waiting for its newline: only a read from the
     * stream's end can.
     */
    private function isOpenAt(PartRun $part, OutputStream $stream, int $endByte): bool
    {
        if ($endByte !== $part->committedLengthOf($stream)) {
            return false;
        }

        return $this->output->openLineStart($part, $stream) < $endByte;
    }

    /**
     * Where the newer lines of these streams of a part start.
     *
     * @param  list<OutputStream>  $streams
     */
    private function laterOf(ProcessRun $run, PartRun $part, array $streams): LaterOutputData
    {
        $starts = [];

        foreach ($streams as $stream) {
            $starts[] = new StreamPositionData($stream, $this->output->openLineStart($part, $stream));
        }

        return new LaterOutputData($run->id, $part->id, $starts);
    }

    /**
     * @param  list<OutputStream>  $streams
     */
    private function earlierAt(EarlierOutputData $position, array $streams, int $before): EarlierOutputData|null
    {
        if ($streams === []) {
            return null;
        }

        return new EarlierOutputData($position->runId, $position->partId, $streams, $before);
    }

    private function partOf(ProcessRun $run, string $partId): PartRun
    {
        return $run->parts->firstWhere('id', $partId) ?? throw DockSourceUnavailable::of('part', $partId);
    }

    /**
     * @param  list<OutputStream>  $streams
     */
    private function lengthOfLast(PartRun $part, array $streams): int
    {
        if ($streams === []) {
            return 0;
        }

        return $part->committedLengthOf($streams[array_key_last($streams)]);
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
     * The one stream the lines come from, or combined when they come from more than one.
     *
     * @param  list<OutputStream>  $streams
     */
    private function streamOf(array $streams): ConsoleStream
    {
        if (count($streams) === 1) {
            return ConsoleStream::of($streams[0]);
        }

        if (count($streams) === 0) {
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
