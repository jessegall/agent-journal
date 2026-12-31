<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Exceptions\HookProgramAway;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\ArgumentValue;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\CommandStart;
use App\Engine\Shell\Lines\Dto\Redirect;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\Shell\Lines\Enums\RedirectType;
use Illuminate\Container\Attributes\Scoped;

/**
 * Says whether a shell line does nothing besides running the allowed commands, as the program in Rust says it.
 */
#[Scoped]
final readonly class AllowedLineMatcher
{
    /**
     * The folders of the programs of a machine, in which a program is the one its name says.
     */
    private const array PROGRAM_FOLDERS = ['/usr/bin/', '/bin/', '/usr/local/bin/', '/opt/homebrew/bin/'];

    /**
     * The places a redirect can use without touching a file.
     */
    private const array HARMLESS_PLACES = ['/dev/null', '/dev/stdin', '/dev/stdout', '/dev/stderr'];

    /**
     * The options of Git that may stand before its subcommand and name no program.
     */
    private const array GIT_FLAGS = [
        '--no-pager',
        '-P',
        '--no-optional-locks',
        '--literal-pathspecs',
        '--no-replace-objects',
    ];

    /**
     * The long options of Git that name a program or a setting, however much of them is written.
     */
    private const array GIT_PROGRAM_OPTIONS = [
        '--config-env',
        '--exec-path',
        '--exec',
        '--upload-pack',
        '--receive-pack',
        '--extcmd',
        '--open-files-in-pager',
    ];

    /**
     * What opens a command inside a parameter or a sum.
     */
    private const array HIDDEN_COMMANDS = ['$(', '`', '<(', '>('];

    public function __construct(private ShellLineReader $lines) {}

    /**
     * Whether each command of the line begins as an allowed one does and the line does nothing else; not when the line
     * cannot be read.
     *
     * @param  string  $command
     * @param  list<string>  $allowed  each as its program and first words, such as git commit
     * @return bool
     */
    public function allows(string $command, array $allowed): bool
    {
        try {
            $line = $this->lines->read($command);
        } catch (HookProgramAway) {
            return false;
        }

        if (! $this->isPlainLine($line)) {
            return false;
        }

        return array_all($line->segments, $this->allowsPart(?, $line, $allowed));
    }

    /**
     * Whether the line is read whole, has a command, and redirects nothing risky around its commands.
     */
    private function isPlainLine(ShellLine $line): bool
    {
        if ($line->outcome->isNot(LineOutcome::Complete) || $line->segments === []) {
            return false;
        }

        return ! $this->hasRiskyRedirect($line->compoundRedirects, $line);
    }

    /**
     * Whether one command of the line is plain and begins as an allowed one does.
     *
     * @param  CommandSegment  $segment
     * @param  ShellLine  $line
     * @param  list<string>  $allowed
     * @return bool
     */
    private function allowsPart(CommandSegment $segment, ShellLine $line, array $allowed): bool
    {
        if (! $this->isPlainSegment($segment, $line)) {
            return false;
        }

        foreach ($segment->programName() as $program) {
            return $this->isNamed($program) && $this->beginsAsOne(basename($program), $segment->arguments, $allowed);
        }

        return false;
    }

    /**
     * Whether the command has no assignment or wrapper, and nothing in it redirects riskily or hides a command.
     */
    private function isPlainSegment(CommandSegment $segment, ShellLine $line): bool
    {
        $isWrapped = $segment->behind->filter(static fn (CommandStart $start): bool => $start->start === 0)->isEmpty();

        if ($segment->assignments !== [] || $isWrapped || $this->hasRiskyRedirect($segment->redirects, $line)) {
            return false;
        }

        return ! $this->hasHiddenCommand($segment->arguments, $line);
    }

    /**
     * Whether any of the redirects is risky.
     *
     * @param  list<Redirect>  $redirects
     * @param  ShellLine  $line
     * @return bool
     */
    private function hasRiskyRedirect(array $redirects, ShellLine $line): bool
    {
        return array_any($redirects, $this->isRisky(?, $line));
    }

    /**
     * Whether any of the arguments hides a command.
     *
     * @param  list<Argument>  $arguments
     * @param  ShellLine  $line
     * @return bool
     */
    private function hasHiddenCommand(array $arguments, ShellLine $line): bool
    {
        return array_any($arguments, fn (Argument $word): bool => $this->hidesCommand($word->values, $line));
    }

    /**
     * Whether the program is written by its name, alone or in a folder of the programs of a machine.
     */
    private function isNamed(string $program): bool
    {
        return ! str_contains($program, '/') || $this->isInProgramFolder($program);
    }

    /**
     * Whether the program stands right in a folder of the programs of a machine.
     */
    private function isInProgramFolder(string $program): bool
    {
        $name = basename($program);

        return array_any(self::PROGRAM_FOLDERS, static fn (string $folder): bool => $program === "{$folder}{$name}");
    }

    /**
     * Whether the program begins as an allowed command does; of Git, after the options that may stand before its
     * subcommand, and only when no option names a program.
     *
     * @param  string  $program
     * @param  list<Argument>  $arguments
     * @param  list<string>  $allowed
     * @return bool
     */
    private function beginsAsOne(string $program, array $arguments, array $allowed): bool
    {
        $words = $arguments;

        if ($program === 'git') {
            foreach ($this->afterGitOptions($arguments) as $start) {
                $words = array_slice($arguments, $start);

                return $this->namesNoProgram($words) && $this->isAmong($program, $words, $allowed);
            }

            return false;
        }

        return $this->isAmong($program, $words, $allowed);
    }

    /**
     * Whether the words after the program are those of an allowed command.
     *
     * @param  string  $program
     * @param  list<Argument>  $words
     * @param  list<string>  $allowed
     * @return bool
     */
    private function isAmong(string $program, array $words, array $allowed): bool
    {
        return array_any($allowed, $this->isThatOne(?, $program, $words));
    }

    /**
     * Whether the program and the words after it begin as the allowed command does.
     *
     * @param  string  $command
     * @param  string  $program
     * @param  list<Argument>  $words
     * @return bool
     */
    private function isThatOne(string $command, string $program, array $words): bool
    {
        $expected = explode(' ', $command);

        if (array_shift($expected) !== $program) {
            return false;
        }

        return array_all($expected, fn (string $word, int $place): bool => $this->isWordAt($words, $place, $word));
    }

    /**
     * Whether the argument at the place is written out as the word.
     *
     * @param  list<Argument>  $words
     * @param  int  $place
     * @param  string  $word
     * @return bool
     */
    private function isWordAt(array $words, int $place, string $word): bool
    {
        foreach (array_slice($words, $place, 1) as $argument) {
            return $argument->literal()->select($word)->isDefined();
        }

        return false;
    }

    /**
     * The place of the subcommand of Git; none when an option before it may name a program.
     *
     * @param  list<Argument>  $arguments
     * @return iterable<int>
     */
    private function afterGitOptions(array $arguments): iterable
    {
        for ($place = 0; $place < count($arguments); $place++) {
            foreach ($arguments[$place]->literal() as $word) {
                if ($word === '-C') {
                    $folder = $arguments[++$place] ?? null;

                    // One word, so nothing in it can stand for another option.
                    if ($folder !== null && $folder->literal()->isEmpty() && ! $this->isQuoted($folder)) {
                        return;
                    }

                    continue 2;
                }

                if (! str_starts_with($word, '-')) {
                    yield $place;

                    return;
                }

                if (in_array($word, self::GIT_FLAGS, true)) {
                    continue 2;
                }
            }

            return;
        }
    }

    /**
     * Whether no word from the subcommand on is an option that names a program or a setting.
     *
     * @param  list<Argument>  $words
     * @return bool
     */
    private function namesNoProgram(array $words): bool
    {
        foreach ($words as $argument) {
            if ($argument->matches('/^--$/D')) {
                return true;
            }

            if ($this->isProgramArgument($argument)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the argument is written out as an option that names a program or a setting.
     */
    private function isProgramArgument(Argument $argument): bool
    {
        return $argument->literal()->filter($this->isProgramOption(...))->isDefined();
    }

    /**
     * Whether the word is an option of Git that names a program or a setting.
     */
    private function isProgramOption(string $word): bool
    {
        if (! str_starts_with($word, '--')) {
            return str_starts_with($word, '-c');
        }

        $name = explode('=', $word, 2)[0];

        return strlen($name) > 3 && $this->isStartOfProgramOption($name);
    }

    /**
     * Whether a long option that names a program or a setting begins with the name.
     */
    private function isStartOfProgramOption(string $name): bool
    {
        return array_any(self::GIT_PROGRAM_OPTIONS, str_starts_with(?, $name));
    }

    /**
     * Whether the redirect writes a file, or runs a command that is not read.
     */
    private function isRisky(Redirect $redirect, ShellLine $line): bool
    {
        if ($this->hidesCommand($redirect->target->values, $line)) {
            return true;
        }

        foreach ($redirect->hereDocument as $document) {
            foreach ($document->bodyArgument as $body) {
                return $this->hidesCommand($body->values, $line);
            }

            return false;
        }

        if (! $redirect->type->isOneOf(
            RedirectType::Output,
            RedirectType::Append,
            RedirectType::Clobber,
            RedirectType::OutputAndError,
            RedirectType::AppendOutputAndError,
            RedirectType::ReadWrite,
            RedirectType::DuplicateOutput,
        )) {
            return false;
        }

        foreach ($redirect->target->literal() as $place) {
            $isOpenOutput = $redirect->type->is(RedirectType::DuplicateOutput)
                && preg_match('/^\d*-?$/', $place) === 1;

            return ! $isOpenOutput && ! in_array($place, self::HARMLESS_PLACES, true)
                && preg_match('~^/dev/fd/\d+$~', $place) !== 1;
        }

        return true;
    }

    /**
     * Whether a parameter or a sum holds a command, which is not read as one of the line.
     *
     * @param  list<ArgumentValue>  $values
     * @param  ShellLine  $line
     * @return bool
     */
    private function hidesCommand(array $values, ShellLine $line): bool
    {
        return array_any($values, $this->holdsCommand(?, $line));
    }

    /**
     * Whether the value is a parameter or a sum with a command in it, or quoted text that holds one.
     */
    private function holdsCommand(ArgumentValue $value, ShellLine $line): bool
    {
        if ($value->type->is(ArgumentValueType::DoubleQuoted)) {
            return $this->hidesCommand($value->values, $line);
        }

        if (! $value->type->isOneOf(ArgumentValueType::Parameter, ArgumentValueType::Arithmetic)) {
            return false;
        }

        $inside = substr($value->span->slice($line->source), 2);

        return array_any(self::HIDDEN_COMMANDS, str_contains($inside, ?));
    }

    /**
     * Whether any part of the argument is quoted or escaped.
     */
    private function isQuoted(Argument $argument): bool
    {
        return array_any($argument->values, static fn (ArgumentValue $value): bool => $value->type->isOneOf(
            ArgumentValueType::Escape,
            ArgumentValueType::SingleQuoted,
            ArgumentValueType::DoubleQuoted,
        ));
    }
}
