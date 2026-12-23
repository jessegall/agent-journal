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
        return $this->readAt($line, $folder, isInContainer: false, depth: 0);
    }

    /**
     * What the line does with scripts, at a depth within the lines that hold it.
     *
     * @param  ShellLine  $line
     * @param  Option<string>  $folder
     * @param  bool  $isInContainer
     * @param  int  $depth
     * @return ScriptReading
     */
    private function readAt(ShellLine $line, Option $folder, bool $isInContainer, int $depth): ScriptReading
    {
        $reading = new ScriptReading();

        foreach ($line->segments as $index => $segment) {
            foreach ($this->commandOf($segment, $isInContainer) as $command) {
                $runs = [...self::runOf($command, $line, $folder), ...self::inputRunOf($command, $line, $index, $folder)];
                $reading = $reading->with(new ScriptReading($runs, self::writtenBy($segment, $folder)));

                foreach ($this->shellSourceIn($command, $depth) as $source) {
                    $inner = $this->readAt($source, $folder, $command->isInContainer, $depth + 1);
                    $reading = $reading->with($inner);
                }

                $folder = $command->folderAfter($folder);
            }
        }

        return $reading;
    }

    /**
     * The command the segment runs behind its wrappers; none when its program is only known when the line runs.
     *
     * @param  CommandSegment  $segment
     * @param  bool  $isInContainer
     * @return Option<InnerCommand>
     */
    private function commandOf(CommandSegment $segment, bool $isInContainer): Option
    {
        $command = [...$segment->program, ...$segment->arguments];

        while ($command !== []) {
            $name = $command[0]->literal();
            $arguments = array_slice($command, 1);
            $program = $this->rules->programNamed(basename($name->getOrElse('')));
            $ownArguments = $this->rules->withoutLeadingOptions($program, $arguments);
            $wrapper = $this->rules->wrapperOf($program, $ownArguments);

            if ($wrapper->isEmpty()) {
                return $name->map(static fn (string $written): InnerCommand => new InnerCommand(
                    $written,
                    $arguments,
                    $isInContainer,
                ));
            }

            $isInContainer = $isInContainer || in_array($program, self::CONTAINER_PROGRAMS, true);
            $command = self::wrappedBy($wrapper->get(), $ownArguments);
        }

        return new None();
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

            $cursor->advance($takesNext ? 2 : 1);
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
     * @param  InnerCommand  $command
     * @param  ShellLine  $line
     * @param  Option<string>  $folder
     * @return Option<ScriptRun>
     */
    private static function runOf(InnerCommand $command, ShellLine $line, Option $folder): Option
    {
        $program = $command->inlineScript()->map(
            static fn (Argument $script): ScriptRun => ScriptRun::ofProgram(
                $script->span->slice($line->source),
                $command->isInContainer,
            ),
        );

        $isFile = $command->isPath() && $command->interpreter()->isEmpty();
        $file = $isFile ? new Some($command->program) : $command->scriptFile();

        return $program->orElse($file->map(
            static fn (string $path): ScriptRun => ScriptRun::ofFile(
                ScriptPath::from($folder, $path),
                $command->isInContainer,
            ),
        ));
    }

    /**
     * The script an interpreter reads from its input: a here document, a file, or what the command before it writes out
     * into the pipe.
     *
     * @param  InnerCommand  $command
     * @param  ShellLine  $line
     * @param  int  $index  the place of the command's segment in the line
     * @param  Option<string>  $folder
     * @return Option<ScriptRun>
     */
    private static function inputRunOf(InnerCommand $command, ShellLine $line, int $index, Option $folder): Option
    {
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
                        ScriptPath::from($folder, $path),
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
     * @param  CommandSegment  $segment
     * @param  Option<string>  $folder
     * @return list<string>
     */
    private static function writtenBy(CommandSegment $segment, Option $folder): array
    {
        $paths = [];

        if ($segment->programName()->filter(in_array(?, self::TEXT_WRITERS, true))->isEmpty()) {
            return $paths;
        }

        foreach ($segment->redirects as $redirect) {
            if (! in_array($redirect->type, self::WRITING_REDIRECTS, true)) {
                continue;
            }

            foreach ($redirect->target->literal() as $path) {
                $paths[] = ScriptPath::from($folder, $path);
            }
        }

        return $paths;
    }

    /**
     * The line a shell is given to run, such as after -c; none past the depth limit or for any other program.
     *
     * @param  InnerCommand  $command
     * @param  int  $depth
     * @return Option<ShellLine>
     */
    private function shellSourceIn(InnerCommand $command, int $depth): Option
    {
        $isShell = $command->interpreter()->filter(static fn (Interpreter $found): bool => $found->isShell());

        if ($isShell->isEmpty() || ShellLimit::Depth->isPassedBy($depth + 1)) {
            return new None();
        }

        return $command->inlineScript()
            ->flatMap(static fn (Argument $script): Option => $script->literal())
            ->map(fn (string $source): ShellLine => $this->reader->read($source, ShellDialect::Bash));
    }
}
