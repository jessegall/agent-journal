<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\Dto\ClassificationRuleSet;
use App\Engine\Shell\Classifying\Dto\KnownOption;
use App\Engine\Shell\Classifying\Dto\WrapperRule;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\RedirectType;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Scripts\Dto\ScriptReading;
use App\Engine\Shell\Scripts\Dto\ScriptRun;
use App\Engine\Shell\Wrapping\LineWrapper;

/**
 * Finds the scripts a shell line runs: a file given to an interpreter or run by its path, and a program written inside
 * the line, also behind a wrapper such as sudo or docker exec and inside the source a shell is given.
 */
final readonly class ScriptRunReader
{
    /**
     * The programs that run a command in a container.
     */
    private const array CONTAINER_PROGRAMS = ['docker', 'podman'];

    /**
     * The programs whose output is the text they are given.
     */
    private const array TEXT_WRITERS = ['cat', 'echo', 'printf'];

    /**
     * The redirects that put the output of a command in a file.
     */
    private const array WRITING_REDIRECTS = [RedirectType::Output, RedirectType::Append, RedirectType::Clobber];

    public function __construct(private ClassificationRuleSet $rules, private ShellLineReader $reader) {}

    /**
     * The scripts the line runs and the files it writes, their paths from the folder it runs in.
     *
     * @param  ShellLine  $line
     * @param  Option<string>  $folder
     * @return ScriptReading
     */
    public function read(ShellLine $line, Option $folder = new None()): ScriptReading
    {
        return $this->readAt($line, isInContainer: false, depth: 0, folder: $folder);
    }

    /**
     * Every command the line runs, without its wrappers, and those in the lines it gives a shell.
     *
     * @param  ShellLine  $line
     * @param  bool  $isInContainer
     * @param  int  $depth
     * @return list<ShellInvocation>
     */
    public function commandsIn(ShellLine $line, bool $isInContainer = false, int $depth = 0): array
    {
        $commands = [];

        foreach ($line->segments as $segment) {
            foreach ($this->commandOf($segment, $isInContainer) as $command) {
                $commands[] = $command;

                foreach ($this->shellSourceIn($command, $depth) as $source) {
                    array_push($commands, ...$this->commandsIn($source, $command->isInContainer, $depth + 1));
                }
            }
        }

        return $commands;
    }

    /**
     * What the line does with scripts, at a depth within the lines that hold it.
     *
     * @param  ShellLine  $line
     * @param  bool  $isInContainer
     * @param  int  $depth
     * @param  Option<string>  $folder
     * @return ScriptReading
     */
    private function readAt(
        ShellLine $line,
        bool $isInContainer,
        int $depth,
        Option $folder = new None(),
    ): ScriptReading {
        $reading = new ScriptReading();
        $current = $folder;

        foreach ($line->segments as $index => $segment) {
            foreach ($this->commandOf($segment, $isInContainer) as $command) {
                $run = self::runOf($command, $line, $current);
                $inputRun = self::inputRunOf($command, $line, $index, $current);
                $runs = [...$run, ...$inputRun];
                $writtenPaths = self::writtenBy($command, $segment, $current);
                $reading = $reading->with(new ScriptReading($runs, $writtenPaths));

                foreach ($this->shellSourceIn($command, $depth) as $source) {
                    $inner = $this->readAt($source, $command->isInContainer, $depth + 1, $current);
                    $reading = $reading->with($inner);
                }

                $current = $command->folderAfter($current);
            }
        }

        return $reading;
    }

    /**
     * The command the segment runs behind its wrappers; none when its program is only known when the line runs.
     *
     * @param  CommandSegment  $segment
     * @param  bool  $isInContainer
     * @return Option<ShellInvocation>
     */
    private function commandOf(CommandSegment $segment, bool $isInContainer): Option
    {
        $command = [...$segment->program, ...$segment->arguments];
        $isInside = $isInContainer;

        while ($command !== []) {
            $name = $command[0]->literal();

            if ($name->isEmpty()) {
                return new None();
            }

            $arguments = array_slice($command, 1);
            $basename = basename($name->get());

            if ($basename === LineWrapper::WRAPPER) {
                $command = self::afterExecutor($arguments);

                continue;
            }

            $program = $this->rules->programNamed($basename);
            $wrapperArguments = $this->rules->withoutLeadingOptions($program, $arguments);
            $wrapper = $this->rules->wrapperOf($program, $wrapperArguments);

            if ($wrapper->isEmpty()) {
                return $name->map(static fn (string $written): ShellInvocation => new ShellInvocation(
                    $written,
                    $arguments,
                    $isInside,
                ));
            }

            $isInside = $isInside || in_array($program, self::CONTAINER_PROGRAMS, true);
            $command = self::wrappedBy($wrapper->get(), $wrapperArguments);
        }

        return new None();
    }

    /**
     * The command after the shell executor's flags and segment identifier.
     *
     * @param  list<Argument>  $arguments
     * @return list<Argument>
     */
    private static function afterExecutor(array $arguments): array
    {
        $cursor = new ArgumentCursor($arguments);

        while ($cursor->isAt('--detach', '--unreported')) {
            $cursor->advance();
        }

        $cursor->advance();

        return $cursor->rest();
    }

    /**
     * The command a wrapper runs: what stands after its own words, options and assignments.
     *
     * @param  WrapperRule  $wrapper
     * @param  list<Argument>  $arguments
     * @return list<Argument>
     */
    private static function wrappedBy(WrapperRule $wrapper, array $arguments): array
    {
        $cursor = new ArgumentCursor($arguments);

        $cursor->advance(count($wrapper->subcommands));

        while (! $cursor->isAtEnd()) {
            if ($cursor->isAt('--')) {
                $cursor->advance();

                break;
            }

            $isAssignment = $wrapper->takesAssignments && $cursor->text()->filter(self::isAssignment(...))->isDefined();

            if (! $cursor->isAtOption() && ! $isAssignment) {
                break;
            }

            $takesNext = $cursor->text()->filter(self::takesNextArgument($wrapper, ?))->isDefined();

            $count = $takesNext ? 2 : 1;

            $cursor->advance($count);
        }

        $cursor->advance($wrapper->leadingOperands);

        return $cursor->rest();
    }

    /**
     * Whether the argument sets a variable, NAME=value.
     */
    private static function isAssignment(string $text): bool
    {
        return preg_match('/^[A-Za-z_]\w*=/', $text) === 1;
    }

    /**
     * Whether the value of the wrapper's option is the next argument.
     */
    private static function takesNextArgument(WrapperRule $wrapper, string $option): bool
    {
        return $wrapper->optionFor($option)
            ->filter(static fn (KnownOption $known): bool => $known->takesNextArgument($option))
            ->isDefined();
    }

    /**
     * The script the command names or holds itself.
     *
     * @param  ShellInvocation  $command
     * @param  ShellLine  $line
     * @param  Option<string>  $folder
     * @return Option<ScriptRun>
     */
    private static function runOf(ShellInvocation $command, ShellLine $line, Option $folder = new None()): Option
    {
        $program = $command->inlineScript()
            ->map(static fn (Argument $script): string => $script->literal()->getOrElse(
                $script->span->slice($line->source),
            ))
            ->map(ScriptRun::ofProgram(?, $command->isInContainer));

        if ($program->isDefined()) {
            return $program;
        }

        return self::scriptFileOf($command)->map(self::fileRunOf($command, ?, $folder));
    }

    /**
     * The script file given to the interpreter or executed directly.
     *
     * @param  ShellInvocation  $command
     * @return Option<string>
     */
    private static function scriptFileOf(ShellInvocation $command): Option
    {
        if ($command->isPath() && $command->interpreter()->isEmpty()) {
            return new Some($command->program);
        }

        return $command->scriptFile();
    }

    /**
     * The run of a script file from the command's working folder.
     *
     * @param  ShellInvocation  $command
     * @param  string  $path
     * @param  Option<string>  $folder
     * @return ScriptRun
     */
    private static function fileRunOf(ShellInvocation $command, string $path, Option $folder = new None()): ScriptRun
    {
        $whole = ScriptPath::from($path, $folder);

        return ScriptRun::ofFile($whole, $command->isInContainer);
    }

    /**
     * The script an interpreter reads from its input: a here document, a file, or what the command before it writes out
     * into the pipe.
     *
     * @param  ShellInvocation  $command
     * @param  ShellLine  $line
     * @param  int  $index  the place of the command's segment in the line
     * @param  Option<string>  $folder
     * @return Option<ScriptRun>
     */
    private static function inputRunOf(
        ShellInvocation $command,
        ShellLine $line,
        int $index,
        Option $folder = new None(),
    ): Option {
        if (! $command->readsScriptFromInput()) {
            return new None();
        }

        $redirects = $line->segments[$index]->redirects;
        $before = $line->segments[$index - 1] ?? null;

        if ($before?->join->is(Join::Pipe) === true) {
            $redirects = [...$redirects, ...$before->redirects];
        }

        foreach ($redirects as $redirect) {
            foreach ($redirect->hereDocument as $document) {
                return $document->body->map(static fn (SourceSpan $body): ScriptRun => ScriptRun::ofProgram(
                    $body->slice($line->source),
                    $command->isInContainer,
                ));
            }

            if ($redirect->type->is(RedirectType::Input)) {
                return $redirect->target->literal()->map(
                    static fn (string $path): ScriptRun => ScriptRun::ofFile(
                        ScriptPath::from($path, $folder),
                        isInContainer: false,
                    ),
                );
            }
        }

        return new None();
    }

    /**
     * The files the segment writes text into, as cat and echo do.
     *
     * @param  ShellInvocation  $command
     * @param  CommandSegment  $segment
     * @param  Option<string>  $folder
     * @return list<string>
     */
    private static function writtenBy(
        ShellInvocation $command,
        CommandSegment $segment,
        Option $folder = new None(),
    ): array {
        $paths = [];

        if (! in_array(basename($command->program), self::TEXT_WRITERS, true)) {
            return $paths;
        }

        foreach ($segment->redirects as $redirect) {
            if (! in_array($redirect->type, self::WRITING_REDIRECTS, true)) {
                continue;
            }

            foreach ($redirect->target->literal() as $path) {
                $paths[] = ScriptPath::from($path, $folder);
            }
        }

        return $paths;
    }

    /**
     * The line a shell is given to run, such as after -c; none past the depth limit or for any other program.
     *
     * @param  ShellInvocation  $command
     * @param  int  $depth
     * @return Option<ShellLine>
     */
    private function shellSourceIn(ShellInvocation $command, int $depth): Option
    {
        $isShell = $command->interpreter()->filter(static fn (Interpreter $found): bool => $found->isShell());

        if ($isShell->isEmpty() || ShellLimit::Depth->isPassedBy($depth + 1)) {
            return new None();
        }

        return $command->inlineScript()
            ->flatMap(static fn (Argument $script): Option => $script->literal())
            ->map($this->reader->read(?, ShellDialect::Bash));
    }
}
