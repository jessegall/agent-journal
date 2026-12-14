<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping;

use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Shell\Wrapping\Dtos\WrappedLine;
use Illuminate\Support\Str;

/**
 * Rewrites a shell line so each segment that runs a program starts with the segment wrapper and its id, leaving the
 * rest of the line as the agent wrote it.
 */
final readonly class LineWrapper
{
    /**
     * The program in every agent image that times one segment.
     */
    public const string WRAPPER = 'journal-segment';

    /**
     * What a segment the line runs in the background starts in: a session of its own, so the program that ran the line
     * (Codex ends the line's process group when it returns) leaves it running and it reports its end.
     */
    private const string BACKGROUND_SESSION = 'setsid';

    /**
     * Programs the shell runs itself: wrapped, they would run in a process of their own and lose their effect on the
     * shell, or stop being keywords.
     */
    private const array SHELL_BUILT_INS = [
        '.',
        ':',
        'alias',
        'bg',
        'break',
        'builtin',
        'cd',
        'command',
        'continue',
        'declare',
        'eval',
        'exec',
        'exit',
        'export',
        'fg',
        'getopts',
        'hash',
        'jobs',
        'let',
        'local',
        'popd',
        'pushd',
        'read',
        'readonly',
        'return',
        'set',
        'shift',
        'source',
        'time',
        'times',
        'trap',
        'type',
        'typeset',
        'ulimit',
        'umask',
        'unalias',
        'unset',
        'wait',
    ];

    public function __construct(private ShellLineReader $reader) {}

    /**
     * A shell command rewritten with every segment that runs a program inside the wrapper.
     */
    public function wrapCommand(string $command): WrappedLine
    {
        $line = $this->reader->read($command, ShellDialect::Bash);

        return $this->wrap($line);
    }

    /**
     * The line rewritten with every segment that runs a program inside the wrapper; a line that is not complete is
     * left as it is.
     */
    public function wrap(ShellLine $line): WrappedLine
    {
        if ($line->outcome->isNot(LineOutcome::Complete)) {
            return WrappedLine::from(['source' => $line->source, 'segments' => []]);
        }

        $filtered = array_filter($line->segments, $this->isWrappable(...));
        $wrappable = array_values($filtered);
        $segments = array_map($this->wrappedSegmentOf($line), $wrappable);

        return WrappedLine::from([
            'source' => $this->rewrite($line->source, $wrappable, $segments),
            'segments' => $segments,
        ]);
    }

    /**
     * Whether a segment runs a program written out in the line that is no shell built-in.
     */
    private function isWrappable(CommandSegment $segment): bool
    {
        $name = $segment->programName();

        return $name->isDefined() && $name->get() !== '' && ! in_array($name->get(), self::SHELL_BUILT_INS, true);
    }

    /**
     * Gives a new id to a segment of the line, with its text.
     *
     * @param  ShellLine  $line
     * @return callable(CommandSegment): WrappedSegmentData
     */
    private function wrappedSegmentOf(ShellLine $line): callable
    {
        return fn (CommandSegment $segment) => WrappedSegmentData::from([
            'id' => (string) Str::ulid(),
            'text' => $line->textOf($segment),
        ]);
    }

    /**
     * The source with the wrapper and an id put before each segment's program, and a session of its own before a
     * background segment, from the last segment to the first so the earlier positions hold.
     *
     * @param  string  $source
     * @param  list<CommandSegment>  $wrappable
     * @param  list<WrappedSegmentData>  $segments
     * @return string
     */
    private function rewrite(string $source, array $wrappable, array $segments): string
    {
        $rewritten = $source;

        foreach (array_reverse(array_keys($wrappable)) as $index) {
            $segment = $wrappable[$index];
            $position = $segment->program->get()->span->start;
            $session = $segment->join->is(Join::Background) ? self::BACKGROUND_SESSION.' ' : '';
            $prefix = $session.self::WRAPPER.' '.$segments[$index]->id.' ';
            $rewritten = substr_replace($rewritten, $prefix, $position, 0);
        }

        return $rewritten;
    }
}
