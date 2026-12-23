<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\ClassificationRuleSet;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Dto\WrapperRule;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use App\Engine\Shell\Parsing\Dto\Argument;
use Override;

/**
 * Reads a wrapper such as sudo, env, timeout or xargs: its own options and assignments, then the command it runs,
 * whose actions, reasons and tools join the wrapper's own.
 */
final readonly class WrapperCallClassifier implements CallClassifier
{
    /**
     * The assignment.
     */
    private const string ASSIGNMENT = '/^([A-Za-z_][A-Za-z0-9_]*)=/';

    /**
     * The shells.
     */
    private const array SHELLS = ['sh', 'dash', 'bash', 'zsh'];

    public function __construct(
        private ClassificationRuleSet $rules,
        private AssignmentClassifier $assignments,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return $this->rules->wrapperOf($call->program, $call->arguments)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        $wrapper = $this->rules->wrapperOf($call->program, $call->arguments)->get();
        $cursor = $call->cursor();

        $cursor->advance(count($wrapper->subcommands));

        $unresolved = $this->readWrapperArguments($wrapper, $cursor);

        if ($unresolved->isEmpty()) {
            return $call->unknown(UnresolvedReason::UnknownWrapperOption);
        }

        $cursor->advance($wrapper->leadingOperands);

        $segment = SegmentClassification::known($call->program, $wrapper->actions)
            ->withUnresolved($unresolved->get())
            ->withOnlyReads($wrapper->onlyReads);

        return $this->withCommand($call, $wrapper, $segment, $this->commandOf($wrapper, $cursor->rest()));
    }

    /**
     * Reads the wrapper's own options and assignments up to the command it runs, and gives the reasons its
     * assignments leave; none when it meets an option the wrapper does not accept.
     *
     * @param  WrapperRule  $wrapper
     * @param  ArgumentCursor  $cursor
     * @return Option<list<UnresolvedReason>>
     */
    private function readWrapperArguments(WrapperRule $wrapper, ArgumentCursor $cursor): Option
    {
        $unresolved = [];

        while (! $cursor->isAtEnd()) {
            if ($cursor->isAt('--')) {
                $cursor->advance();

                break;
            }

            $variable = $this->assignedVariable($wrapper, $cursor);

            if ($variable->isDefined()) {
                array_push($unresolved, ...$this->assignments->unresolvedOf($variable->get()));

                $cursor->advance();

                continue;
            }

            if ($this->startsCommand($cursor)) {
                break;
            }

            $option = $cursor->text()->flatMap($wrapper->optionFor(...));

            if ($option->isEmpty()) {
                return None::create();
            }

            $count = $option->get()->takesNextArgument($cursor->text()->get()) ? 2 : 1;

            $cursor->advance($count);
        }

        return new Some($unresolved);
    }

    /**
     * The variable the argument at the cursor assigns, for a wrapper that takes assignments, or none.
     *
     * @param  WrapperRule  $wrapper
     * @param  ArgumentCursor  $cursor
     * @return Option<string>
     */
    private function assignedVariable(WrapperRule $wrapper, ArgumentCursor $cursor): Option
    {
        if (! $wrapper->takesAssignments) {
            return None::create();
        }

        return $cursor->text()->flatMap(self::variableIn(...));
    }

    /**
     * Whether a program is a shell that runs the text it is given.
     */
    private static function isShell(string $program): bool
    {
        return in_array($program, self::SHELLS, true);
    }

    /**
     * The variable an argument assigns, NAME=value; none for any other argument.
     *
     * @param  string  $text
     * @return Option<string>
     */
    private static function variableIn(string $text): Option
    {
        if (preg_match(self::ASSIGNMENT, $text, $match) !== 1) {
            return None::create();
        }

        return new Some($match[1]);
    }

    /**
     * Whether the argument at the cursor starts the command the wrapper runs: it is no option.
     */
    private function startsCommand(ArgumentCursor $cursor): bool
    {
        return ! $cursor->hasText() || ! $cursor->isAtOption();
    }

    /**
     * The command the wrapper runs: the arguments after its own, or echo for a wrapper that runs echo without one.
     *
     * @param  WrapperRule  $wrapper
     * @param  list<Argument>  $rest
     * @return list<Argument>
     */
    private function commandOf(WrapperRule $wrapper, array $rest): array
    {
        $runsEcho = $rest === [] && $wrapper->runsEchoWithoutCommand;

        if (! $runsEcho) {
            return $rest;
        }

        return [Argument::plain('echo')];
    }

    /**
     * The wrapper's segment with the command it runs joined; xargs running a shell runs source it cannot see.
     *
     * @param  ProgramCall  $call
     * @param  WrapperRule  $wrapper
     * @param  SegmentClassification  $segment
     * @param  list<Argument>  $command
     * @return SegmentClassification
     */
    private function withCommand(
        ProgramCall $call,
        WrapperRule $wrapper,
        SegmentClassification $segment,
        array $command,
    ): SegmentClassification {
        if ($command === []) {
            return $segment;
        }

        $runsShell = $command[0]->literal()->filter(self::isShell(...))->isDefined();
        $isSourceUnseen = $runsShell && $wrapper->runsEchoWithoutCommand;

        if ($isSourceUnseen) {
            return $call->unknown(UnresolvedReason::InterpretedSource);
        }

        $ran = $call->classifyCommand($command);

        // xargs adds arguments nobody has seen, so its command must only read whatever options it gets.
        if ($wrapper->runsEchoWithoutCommand && $ran->onlyReads->isNot(ReadOnlyProof::Always)) {
            return $segment->withChildren([$ran->withOnlyReads(ReadOnlyProof::Unproven)]);
        }

        return $segment->withChildren([$ran]);
    }
}
