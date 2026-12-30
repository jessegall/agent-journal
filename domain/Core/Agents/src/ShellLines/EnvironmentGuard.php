<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\ArgumentValue;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\Shell\Scripts\Interpreter;
use App\Engine\Shell\Scripts\ShellInvocation;
use Domain\Core\Agents\Support\RunText;

/**
 * Refuses a line that prints the environment of a program, where the key of a run stands.
 */
final readonly class EnvironmentGuard
{
    /**
     * The variable that holds the key of a run.
     */
    private const string KEY = 'JOURNAL_TOKEN';

    /**
     * How many lines deep a shell that runs a shell is followed.
     */
    private const int DEPTH_LIMIT = 32;

    /**
     * The letters of ps options that take the rest of their word, or the next word, as their value.
     */
    private const string PS_VALUE_LETTERS = 'oOpuUtgGsCNk';

    /**
     * The same for the letters written without a dash, where u only picks what is shown.
     */
    private const string PS_PLAIN_VALUE_LETTERS = 'oOpUtk';

    /**
     * The long options of ps whose value is the next word.
     */
    private const array PS_VALUE_OPTIONS = [
        '--sort',
        '--pid',
        '--ppid',
        '--format',
        '--user',
        '--group',
        '--cols',
        '--columns',
        '--width',
        '--rows',
        '--lines',
        '--sid',
        '--tty',
        '--quick-pid',
    ];

    /**
     * The words before a command in a loop or a block.
     */
    private const array LEADING_WORDS = [
        'do',
        'then',
        'else',
        'elif',
        'if',
        'while',
        'until',
        '!',
        'sudo',
        'xargs',
        'command',
    ];

    public function __construct(private ShellLineReader $reader) {}

    /**
     * Why the line must be refused, as it prints the environment of a program; none when it may run.
     *
     * @param  ShellLine  $line
     * @return Option<string>
     */
    public function refusalOf(ShellLine $line): Option
    {
        if (! $this->printsEnvironment($line, 0)) {
            return new None();
        }

        return new Some(__('agents.prompts.prints_environment'));
    }

    /**
     * Whether a command of the line, or of a line it gives a shell, prints an environment.
     */
    private function printsEnvironment(ShellLine $line, int $depth): bool
    {
        $inSegment = array_any(
            $line->segments,
            fn (CommandSegment $segment): bool => $this->segmentPrints($segment, $line, $depth),
        );

        return $inSegment || self::blockPrints($line);
    }

    /**
     * Whether the command of the segment prints an environment.
     */
    private function segmentPrints(CommandSegment $segment, ShellLine $line, int $depth): bool
    {
        $arguments = [...$segment->program, ...$segment->arguments];
        $words = array_map(self::wordOf(...), $arguments);
        $targets = [];

        foreach ($segment->redirects as $redirect) {
            $targets[] = self::wordOf($redirect->target);
        }

        if (array_any([...$words, ...$targets], self::isEnvironmentFile(...))) {
            return true;
        }

        $behind = $segment->wordsBehindWrappers();

        if ($behind === []) {
            return self::isBareEnv($words);
        }

        $command = array_map(self::wordOf(...), $behind);

        if (self::commandPrints($command) || self::echoesKey($command, $behind, $line)) {
            return true;
        }

        return $this->shellSourceIn($behind, $depth)
            ->filter(fn (ShellLine $source): bool => $this->printsEnvironment($source, $depth + 1))
            ->isDefined();
    }

    /**
     * The line a shell is given with -c; none for any other command and past the depth limit.
     *
     * @param  non-empty-list<Argument>  $words
     * @param  int  $depth
     * @return Option<ShellLine>
     */
    private function shellSourceIn(array $words, int $depth): Option
    {
        $command = new ShellInvocation(self::wordOf($words[0]), array_slice($words, 1), isInContainer: false);
        $isShell = $command->interpreter()->filter(static fn (Interpreter $found): bool => $found->isShell());

        if ($isShell->isEmpty() || $depth >= self::DEPTH_LIMIT) {
            return new None();
        }

        return $command->inlineScript()
            ->flatMap(static fn (Argument $script): Option => $script->literal())
            ->map($this->reader->read(...));
    }

    /**
     * Whether a loop or a block, which the reader does not split, prints an environment.
     */
    private static function blockPrints(ShellLine $line): bool
    {
        if ($line->outcome->is(LineOutcome::Complete)) {
            return false;
        }

        $text = RunText::of($line);
        $pieces = preg_split('/[;|&(){}\n`]+/', $text) ?: [$text];
        $commands = array_map(self::blockWordsOf(...), $pieces);

        if (array_any($commands, self::commandPrints(...)) || array_any($commands, self::isBareEnv(...))) {
            return true;
        }

        $namesKey = preg_match('/\$\{?'.self::KEY.'\b/', $line->source) !== 0;
        $echoes = array_any($commands, static fn (array $words): bool => $words !== [] && self::isEcho($words[0]));

        return ($namesKey && $echoes) || preg_match('#/proc/[^\s\'"]*environ\b#', $line->source) !== 0;
    }

    /**
     * The words of a command in a loop or a block, without the words that lead up to it.
     *
     * @param  string  $piece
     * @return list<string>
     */
    private static function blockWordsOf(string $piece): array
    {
        $words = preg_split('/\s+/', $piece, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        while ($words !== [] && in_array($words[0], self::LEADING_WORDS, true)) {
            array_shift($words);
        }

        return $words;
    }

    /**
     * The text of the argument, with a star for each part that is only known when the line runs.
     */
    private static function wordOf(Argument $argument): string
    {
        return implode(array_map(self::textOf(...), $argument->values));
    }

    /**
     * The text of one part of an argument, with a star when it is only known as the line runs.
     */
    private static function textOf(ArgumentValue $value): string
    {
        if ($value->type->is(ArgumentValueType::DoubleQuoted)) {
            return implode(array_map(self::textOf(...), $value->values));
        }

        return $value->literalPieces()->map(implode(...))->getOrElse('*');
    }

    /**
     * Whether the word names the file that holds the environment of a process.
     */
    private static function isEnvironmentFile(string $word): bool
    {
        return str_starts_with($word, '/proc/') && str_ends_with($word, '/environ');
    }

    /**
     * Whether env is given no command to run, so it prints the environment.
     *
     * @param  list<string>  $words
     * @return bool
     */
    private static function isBareEnv(array $words): bool
    {
        $place = array_find_key($words, static fn (string $word): bool => basename($word) === 'env');

        if ($place === null) {
            return false;
        }

        $rest = array_slice($words, $place + 1);
        $isValue = false;

        foreach ($rest as $word) {
            if ($isValue) {
                $isValue = false;

                continue;
            }

            $isProgram = ! str_starts_with($word, '-') && ! str_contains($word, '=');

            if ($isProgram || in_array($word, ['--help', '--version'], true)) {
                return false;
            }

            $isValue = in_array($word, ['-u', '-C'], true);
        }

        return true;
    }

    /**
     * Whether the command, without its wrappers, prints an environment.
     *
     * @param  list<string>  $words  its program first
     * @return bool
     */
    private static function commandPrints(array $words): bool
    {
        if ($words === []) {
            return false;
        }

        $arguments = array_slice($words, 1);

        return match (basename($words[0])) {
            'ps' => self::psShowsEnvironment($arguments),
            'printenv' => self::printenvPrints($arguments),
            'set' => $arguments === [],
            'export', 'declare', 'typeset' => self::listsVariables($arguments),
            'launchctl' => array_intersect(array_slice($arguments, 0, 1), ['print', 'procinfo']) !== [],
            'docker', 'podman' => self::inspectShowsEnvironment($arguments),
            default => false,
        };
    }

    /**
     * Whether ps is told to show environments: -E, or an e among the options written without a dash.
     *
     * @param  list<string>  $arguments
     * @return bool
     */
    private static function psShowsEnvironment(array $arguments): bool
    {
        $isValue = false;

        foreach ($arguments as $argument) {
            if ($isValue) {
                $isValue = false;

                continue;
            }

            if (str_starts_with($argument, '--')) {
                $isValue = in_array($argument, self::PS_VALUE_OPTIONS, true);

                continue;
            }

            $isDashed = str_starts_with($argument, '-');
            $letters = self::lettersOf($isDashed, $argument);

            if (! ctype_alpha($letters) && ! $isDashed) {
                continue;
            }

            $valueLetters = $isDashed ? self::PS_VALUE_LETTERS : self::PS_PLAIN_VALUE_LETTERS;

            foreach (str_split($letters) as $index => $letter) {
                if ($letter === 'E' || ($letter === 'e' && ! $isDashed)) {
                    return true;
                }

                if (str_contains($valueLetters, $letter)) {
                    $isValue = $index === strlen($letters) - 1;

                    break;
                }
            }
        }

        return false;
    }

    /**
     * Whether printenv prints every variable, or the key.
     *
     * @param  list<string>  $arguments
     * @return bool
     */
    private static function printenvPrints(array $arguments): bool
    {
        $names = array_filter($arguments, static fn (string $argument): bool => ! str_starts_with($argument, '-'));

        return $names === [] || in_array(self::KEY, $names, true);
    }

    /**
     * Whether export, declare or typeset lists the variables, or the key.
     *
     * @param  list<string>  $arguments
     * @return bool
     */
    private static function listsVariables(array $arguments): bool
    {
        $options = array_filter($arguments, static fn (string $argument): bool => str_starts_with($argument, '-'));
        $names = array_diff($arguments, $options);
        $letters = implode($options);

        if ($names !== []) {
            return str_contains($letters, 'p') && in_array(self::KEY, $names, true);
        }

        return $options === [] || strpbrk($letters, 'px') !== false;
    }

    /**
     * Whether docker inspect of a container shows its environment: without a format, or with one that holds it.
     *
     * @param  list<string>  $arguments
     * @return bool
     */
    private static function inspectShowsEnvironment(array $arguments): bool
    {
        if (array_slice($arguments, 0, 1) === ['container']) {
            array_shift($arguments);
        }

        if (array_slice($arguments, 0, 1) !== ['inspect']) {
            return false;
        }

        $line = ' '.implode(' ', $arguments);

        if (preg_match('/ --type[ =](image|network|volume)\b/', $line) === 1) {
            return false;
        }

        if (preg_match('/ (?:-f|--format)(?:=| )?(.*)$/s', $line, $found) !== 1) {
            return true;
        }

        return preg_match('/Env|\*|^json\b|\{\{\s*(?:json\s+)?\.(?:Config)?\s*\}\}/', $found[1]) === 1;
    }

    /**
     * Whether the program writes out what it is given.
     */
    private static function isEcho(string $program): bool
    {
        return in_array(basename($program), ['echo', 'printf', 'print'], true);
    }

    /**
     * Whether the command writes out the variable that holds the key.
     *
     * @param  list<string>  $command
     * @param  list<Argument>  $arguments
     * @param  ShellLine  $line
     * @return bool
     */
    private static function echoesKey(array $command, array $arguments, ShellLine $line): bool
    {
        if (! self::isEcho($command[0])) {
            return false;
        }

        return array_any(
            $arguments,
            static fn (Argument $argument): bool => self::expandsKey($argument->values, $line),
        );
    }

    /**
     * Whether one of the values is, or holds, the variable of the key.
     *
     * @param  list<ArgumentValue>  $values
     * @param  ShellLine  $line
     * @return bool
     */
    private static function expandsKey(array $values, ShellLine $line): bool
    {
        return array_any($values, static fn (ArgumentValue $value): bool => self::expandsKey($value->values, $line)
            || ($value->type->is(ArgumentValueType::Parameter)
                && str_contains($value->span->slice($line->source), self::KEY)));
    }

    /**
     * The letters of the argument without its dash.
     */
    private static function lettersOf(bool $isDashed, string $argument): string
    {
        if (! $isDashed) {
            return $argument;
        }

        return substr($argument, 1);
    }
}
