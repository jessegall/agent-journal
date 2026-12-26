<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\Join;
use App\Engine\Shell\Lines\Enums\RedirectType;
use App\Engine\Shell\Scripts\Dto\ScriptReading;
use App\Engine\Shell\Scripts\Dto\ScriptRun;

/**
 * Finds the scripts a shell line runs: a file given to an interpreter or run by its path, and a program written inside
 * the line, also behind a wrapper such as sudo or docker exec and inside the source a shell is given.
 */
final readonly class ScriptRunReader
{
    /**
     * The programs whose output is the text they are given.
     */
    private const array TEXT_WRITERS = ['cat', 'echo', 'printf'];

    /**
     * The redirects that put the output of a command in a file.
     */
    private const array WRITING_REDIRECTS = [RedirectType::Output, RedirectType::Append, RedirectType::Clobber];

    /**
     * How many lines deep a shell that runs a shell is followed.
     */
    private const int DEPTH_LIMIT = 32;

    public function __construct(private ShellLineReader $reader) {}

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
            foreach (self::commandOf($segment, $isInContainer) as $command) {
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
            foreach (self::commandOf($segment, $isInContainer) as $command) {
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
    private static function commandOf(CommandSegment $segment, bool $isInContainer): Option
    {
        $words = $segment->wordsBehindWrappers();
        $isInside = $isInContainer || $segment->runsInContainer();

        return Option::fromArraysValue($words, 0)
            ->flatMap(static fn (Argument $program): Option => $program->literal())
            ->map(static fn (string $name): ShellInvocation => new ShellInvocation(
                $name,
                array_slice($words, 1),
                $isInside,
            ));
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
                $program = $document->body->slice($line->source);

                return new Some(ScriptRun::ofProgram($program, $command->isInContainer));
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

        if ($isShell->isEmpty() || $depth >= self::DEPTH_LIMIT) {
            return new None();
        }

        return $command->inlineScript()
            ->flatMap(static fn (Argument $script): Option => $script->literal())
            ->map($this->reader->read(...));
    }
}
