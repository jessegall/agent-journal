<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping;

use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;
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
     * The wrapper's option for a segment the line runs in the background: the wrapper starts it in a session of its own
     * where the machine can, so a program that ends the line's process group when it returns leaves it running.
     */
    private const string DETACH_OPTION = '--detach';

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

        return $name->isDefined() && Option::fromValue($name->get())->isDefined() && ! in_array($name->get(), self::SHELL_BUILT_INS, true);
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
            $prefix = $this->prefixOf($segment, $segments[$index]);
            $rewritten = substr_replace($rewritten, $prefix, $position, 0);
        }

        return $rewritten;
    }

    /**
     * What goes before a segment's program: the wrapper, a session of its own for a background segment, and its id.
     */
    private function prefixOf(CommandSegment $segment, WrappedSegmentData $wrapped): string
    {
        $words = [
            self::WRAPPER,
        ];

        if ($segment->join->is(Join::Background)) {
            $words[] = self::DETACH_OPTION;
        }

        $words[] = $wrapped->id;

        return implode(' ', $words).' ';
    }
}
