<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Contracts\LineTokenSource;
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
     * The variable that names the line to the wrapper: the id of its first segment and the process of its shell. The
     * segments of one line are reported together; a wrapper of an older version does nothing with it.
     */
    private const string NOTES_VARIABLE = 'JOURNAL_LINE';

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
     * The variable of a segment whose arguments go to its program as they are, with the token of a secret and all.
     */
    private const string LITERAL_VARIABLE = 'JOURNAL_LINE_LITERAL';

    /**
     * What goes before a line that gets one id for all of it: every program it starts finds the id in its environment,
     * and the script beside it notes the id, where the terminal or the image has one.
     */
    private const string MARK_FORMAT = 'export JOURNAL_SEGMENT=%s; '
        .'[ ! -r "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/mark-line.sh" ] || '
        .'. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/mark-line.sh"; ';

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
        'coproc',
        'declare',
        'dirs',
        'disown',
        'enable',
        'eval',
        'exec',
        'exit',
        'export',
        'fg',
        'getopts',
        'hash',
        'jobs',
        'kill',
        'let',
        'local',
        'mapfile',
        'noglob',
        'popd',
        'pushd',
        'read',
        'readarray',
        'readonly',
        'return',
        'set',
        'setopt',
        'shift',
        'shopt',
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
        'unsetopt',
        'wait',
    ];

    /**
     * The built-ins that start the programs they are given, which then run outside the wrapper.
     */
    private const array STARTING_BUILT_INS = [
        '.',
        'builtin',
        'command',
        'coproc',
        'eval',
        'exec',
        'noglob',
        'source',
        'time',
        'trap',
    ];

    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wrap(ShellLine $line, bool $fillsSecrets = true, bool $marksLine = false): WrappedLine
    {
        $wrapped = $this->wrapSegments($line, $fillsSecrets);

        if (! $marksLine || ! $this->startsOutsideWrapper($line)) {
            return $wrapped;
        }

        $mark = WrappedSegmentData::from([
            'id' => (string) Str::ulid(),
            'text' => $line->source,
        ]);

        return new WrappedLine(sprintf(self::MARK_FORMAT, $mark->id).$wrapped->source, [...$wrapped->segments, $mark]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasTokens(ShellLine $line): bool
    {
        return $this->tokensIn($line->source) !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unfilledTokensOf(ShellLine $line): array
    {
        $left = $line->source;

        if ($line->outcome->is(LineOutcome::Complete)) {
            foreach (array_filter($line->segments, $this->isWrappable(...)) as $segment) {
                foreach ($segment->arguments as $argument) {
                    $length = strlen($argument->span->slice($line->source));
                    $left = substr_replace($left, str_repeat(' ', $length), $argument->span->start, $length);
                }
            }
        }

        return array_keys($this->tokensIn($left));
    }

    /**
     * The line with every segment that runs a program inside the wrapper; one that is not complete as it is.
     */
    private function wrapSegments(ShellLine $line, bool $fillsSecrets): WrappedLine
    {
        if ($line->outcome->isNot(LineOutcome::Complete)) {
            return new WrappedLine($line->source, []);
        }

        $filtered = array_filter($line->segments, $this->isWrappable(...));
        $wrappable = array_values($filtered);
        $segments = array_map($this->wrappedSegmentOf($line), $wrappable);

        $secrets = $this->wordsFor($line->source, $fillsSecrets);

        return new WrappedLine($this->rewrite($line->source, $wrappable, $segments, $secrets), $segments);
    }

    /**
     * Whether the line may start a program outside the wrapper: it is not complete, as a loop, or a segment names its
     * program with a variable or gives it to a built-in.
     */
    private function startsOutsideWrapper(ShellLine $line): bool
    {
        return $line->outcome->isNot(LineOutcome::Complete)
            || array_any($line->segments, $this->isStartedByShell(...));
    }

    /**
     * Whether the shell itself starts what the segment runs.
     */
    private function isStartedByShell(CommandSegment $segment): bool
    {
        if ($segment->program->isEmpty() || $this->isWrappable($segment)) {
            return false;
        }

        $name = $segment->programName();

        return $name->isEmpty() || in_array($name->get(), self::STARTING_BUILT_INS, true);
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
     * The source with the name of the line, the wrapper and an id put before each segment's program, and a session
     * of its own before a background segment, from the last segment to the first so the earlier positions hold.
     *
     * @param  string  $source
     * @param  list<CommandSegment>  $wrappable
     * @param  list<WrappedSegmentData>  $segments
     * @param  list<string>  $secrets  the words that say what the wrapper does with secrets
     * @return string
     */
    private function rewrite(string $source, array $wrappable, array $segments, array $secrets): string
    {
        $rewritten = $source;

        foreach ($this->lastProgramFirst($wrappable) as $index => $segment) {
            $position = $segment->program->get()->span->start;
            $prefix = $this->prefixOf($segment, $segments[$index], $secrets);
            $line = self::NOTES_VARIABLE."={$segments[0]->id}.\$\$";
            $rewritten = substr_replace($rewritten, "{$line} {$prefix}", $position, 0);
        }

        return $rewritten;
    }

    /**
     * The segments under their own index, the one whose program stands last in the line first. A program can stand
     * after the commands that its variables run, as in A=$(date) make.
     *
     * @param  list<CommandSegment>  $wrappable
     * @return array<int, CommandSegment>
     */
    private function lastProgramFirst(array $wrappable): array
    {
        uasort($wrappable, self::byLastProgram(...));

        return $wrappable;
    }

    /**
     * Orders two segments by where their program stands, the last one first.
     */
    private static function byLastProgram(CommandSegment $first, CommandSegment $second): int
    {
        return $second->program->get()->span->start <=> $first->program->get()->span->start;
    }

    /**
     * The words that say what the wrapper does with the tokens in the source: fill them in, or leave them as they are.
     *
     * @param  string  $source
     * @param  bool  $fillsSecrets
     * @return list<string>
     */
    private function wordsFor(string $source, bool $fillsSecrets): array
    {
        if (! $fillsSecrets) {
            return [self::LITERAL_VARIABLE.'=yes'];
        }

        return $this->secretWordsFor($source);
    }

    /**
     * The words that name the secrets whose tokens stand in the source, once each; none without a token.
     *
     * @param  string  $source
     * @return list<string>
     */
    private function secretWordsFor(string $source): array
    {
        $names = $this->tokensIn($source);

        if ($names === []) {
            return [];
        }

        return [self::SECRETS_VARIABLE."='".implode(' ', $names)."'"];
    }

    /**
     * The tokens in the text, each once, with its name; none when no domain has any.
     *
     * @param  string  $text
     * @return array<string, string>
     */
    private function tokensIn(string $text): array
    {
        $tokens = [];

        foreach ($this->journal->extensions()->implementing(LineTokenSource::class)->make() as $source) {
            $tokens = [...$tokens, ...$source->tokensIn($text)];
        }

        return $tokens;
    }

    /**
     * What goes before a segment's program: the wrapper, a session of its own for a background segment, what it does with
     * secrets, and its id.
     *
     * @param  CommandSegment  $segment
     * @param  WrappedSegmentData  $wrapped
     * @param  list<string>  $secrets
     * @return string
     */
    private function prefixOf(CommandSegment $segment, WrappedSegmentData $wrapped, array $secrets): string
    {
        $words = $secrets;

        if ($secrets !== [] && $segment->join->isOneOf(Join::Pipe, Join::PipeWithErrors)) {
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
