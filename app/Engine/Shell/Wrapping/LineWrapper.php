<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping;

use App\Engine\Options\Option;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;
use Illuminate\Support\Str;
use Override;

/**
 * Rewrites a shell line so each segment that runs a program starts with the segment wrapper and its id, leaving the
 * rest of the line as the agent wrote it.
 */
final readonly class LineWrapper implements Contracts\LineWrapper
{
    /**
     * The program in every agent image that times one segment.
     */
    public const string WRAPPER = 'journal-command-executor';

    /**
     * The wrapper's option for a segment the line runs in the background: the wrapper starts it in a session of its own
     * where the machine can, so a program that ends the line's process group when it returns leaves it running.
     */
    private const string DETACH_OPTION = '--detach';

    /**
     * The variable that names the secrets of the line to the wrapper, so each segment masks their values in what it
     * prints; a wrapper of an older version does nothing with it.
     */
    private const string SECRETS_VARIABLE = 'JOURNAL_LINE_SECRETS';

    /**
     * The variable of a segment whose output goes to the next one, which gets it unmasked.
     */
    private const string PIPED_VARIABLE = 'JOURNAL_LINE_PIPED';

    /**
     * The token of a secret, with its id.
     */
    private const string SECRET_TOKEN = '/\[\[secret:([0-9a-z]{26})]]/';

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
     * {@inheritDoc}
     */
    #[Override]
    public function wrap(ShellLine $line): WrappedLine
    {
        if ($line->outcome->isNot(LineOutcome::Complete)) {
            return new WrappedLine($line->source, []);
        }

        $filtered = array_filter($line->segments, $this->isWrappable(...));
        $wrappable = array_values($filtered);
        $segments = array_map($this->wrappedSegmentOf($line), $wrappable);

        return new WrappedLine($this->rewrite($line->source, $wrappable, $segments), $segments);
    }

    /**
     * Whether a segment runs a program written out in the line that is no shell built-in.
     */
    private function isWrappable(CommandSegment $segment): bool
    {
        $name = $segment->programName();

        return $name->isDefined()
            && Option::fromValue($name->get())->isDefined()
            && ! in_array($name->get(), self::SHELL_BUILT_INS, true);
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
        $secretIds = self::secretIdsIn($source);

        foreach (array_reverse(array_keys($wrappable)) as $index) {
            $segment = $wrappable[$index];
            $position = $segment->program->get()->span->start;
            $prefix = $this->prefixOf($segment, $segments[$index], $secretIds);
            $rewritten = substr_replace($rewritten, $prefix, $position, 0);
        }

        return $rewritten;
    }

    /**
     * The ids of the secrets whose tokens stand in the source, once each.
     *
     * @param  string  $source
     * @return list<string>
     */
    private static function secretIdsIn(string $source): array
    {
        preg_match_all(self::SECRET_TOKEN, $source, $tokens);

        return array_values(array_unique($tokens[1]));
    }

    /**
     * What goes before a segment's program: the wrapper, a session of its own for a background segment, the secrets of
     * the line, and its id.
     *
     * @param  CommandSegment  $segment
     * @param  WrappedSegmentData  $wrapped
     * @param  list<string>  $secretIds
     * @return string
     */
    private function prefixOf(CommandSegment $segment, WrappedSegmentData $wrapped, array $secretIds): string
    {
        $words = [];

        if ($secretIds !== []) {
            $words[] = self::SECRETS_VARIABLE."='".implode(' ', $secretIds)."'";
        }

        $isPiped = $segment->join->is(Join::Pipe) || $segment->join->is(Join::PipeWithErrors);

        if ($secretIds !== [] && $isPiped) {
            $words[] = self::PIPED_VARIABLE.'=yes';
        }

        $words[] = self::WRAPPER;

        if ($segment->join->is(Join::Background)) {
            $words[] = self::DETACH_OPTION;
        }

        $words[] = $wrapped->id;

        return implode(' ', $words).' ';
    }
}
