<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\CallClassifiers\AssignmentClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\FindCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\GitCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\JournalCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\RuleCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\ShellCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\SourceReaderCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\WrapperCallClassifier;
use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Data\ClassificationRuleSetData;
use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Parsing\Dtos\Argument;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\ShellLineReader;
use PhpOption\None;

/**
 * Classifies a shell line by the classification rules the journal ships: each segment's program is classified by the first
 * call classifier that reads it, and the line's redirects and background jobs add their own actions.
 */
final readonly class CommandClassifier implements Contracts\CommandClassifier
{
    public function __construct(
        private ClassificationRuleSetData $rules,
        private RedirectClassifier $redirects,
        private AssignmentClassifier $assignments,
        private ShellLineReader $reader,
        private JournalCallClassifier $journal,
        private SourceReaderCallClassifier $sourceReaders,
        private ShellCallClassifier $shells,
        private FindCallClassifier $find,
        private GitCallClassifier $git,
        private WrapperCallClassifier $wrappers,
        private RuleCallClassifier $ruleCalls,
    ) {}

    public function classify(ShellLine $line): LineClassification
    {
        return $this->classifyLineAt($line, 0);
    }

    /**
     * What shell source a program runs does, read as a line of its own; source that cannot be read whole is
     * unknown.
     */
    public function classifySource(string $source, ShellDialect $dialect, int $depth): LineClassification
    {
        $line = $this->reader->read($source, $dialect);

        if ($line->outcome !== LineOutcome::Complete) {
            $unreadable = SegmentClassification::unknown(None::create(), UnresolvedReason::UnsupportedSyntax);

            return new LineClassification([$unreadable], []);
        }

        return $this->classifyLineAt($line, $depth);
    }

    /**
     * What a command does, its program first, or unknown past the depth limit.
     *
     * @param  list<Argument>  $command
     * @return SegmentClassification
     */
    public function classifyCommand(array $command, int $depth): SegmentClassification
    {
        if (ShellLimit::Depth->isPassedBy($depth)) {
            return SegmentClassification::unknown(None::create(), UnresolvedReason::UnsupportedSyntax);
        }

        $name = $command[0]->literal()->filterNot(self::isBlank(...));

        if ($name->isEmpty()) {
            return SegmentClassification::unknown(None::create(), UnresolvedReason::UnresolvedExecutable);
        }

        $program = $this->rules->programNamed(basename($name->get()));
        $call = new ProgramCall($program, array_slice($command, 1), $depth, $this);

        return $this->callClassifierFor($call)->classify($call);
    }

    /**
     * What a line does at a depth: its segments, and the actions of its redirects and background jobs.
     */
    private function classifyLineAt(ShellLine $line, int $depth): LineClassification
    {
        $segments = [];
        $syntaxActions = [];

        foreach ($line->segments as $segment) {
            $segments[] = $this->classifySegment($segment, $depth);
            array_push($syntaxActions, ...$this->syntaxActionsOf($segment));
        }

        foreach ($line->compoundRedirects as $redirect) {
            array_push($syntaxActions, ...$this->redirects->actionsOf($redirect));
        }

        return new LineClassification($segments, $syntaxActions);
    }

    /**
     * What one segment does: its command, with the reasons its assignments and redirects leave.
     */
    private function classifySegment(CommandSegment $segment, int $depth): SegmentClassification
    {
        $unresolved = $this->unresolvedAround($segment);

        if ($segment->program->isEmpty()) {
            return SegmentClassification::withoutProgram()->withUnresolved($unresolved);
        }

        $command = [
            $segment->program->get(),
            ...$segment->arguments,
        ];

        return $this->classifyCommand($command, $depth)->withUnresolved($unresolved);
    }

    /**
     * The reasons a segment's assignments and redirects leave.
     *
     * @return list<UnresolvedReason>
     */
    private function unresolvedAround(CommandSegment $segment): array
    {
        $unresolved = [];

        foreach ($segment->assignments as $assignment) {
            $variable = strstr($assignment->literal()->getOrElse(''), '=', true);
            array_push($unresolved, ...$this->assignments->unresolvedOf((string) $variable));
        }

        foreach ($segment->redirects as $redirect) {
            array_push($unresolved, ...$this->redirects->unresolvedOf($redirect));
        }

        return $unresolved;
    }

    /**
     * The actions a segment's syntax adds to its line: its redirects, and process control for a job left in the
     * background.
     *
     * @return list<Action>
     */
    private function syntaxActionsOf(CommandSegment $segment): array
    {
        $actions = $segment->join === Join::Background ? [Action::ProcessControl] : [];

        foreach ($segment->redirects as $redirect) {
            array_push($actions, ...$this->redirects->actionsOf($redirect));
        }

        return $actions;
    }

    /**
     * The first call classifier that reads the call; the rules read any call the others leave.
     */
    private function callClassifierFor(ProgramCall $call): CallClassifier
    {
        foreach ($this->callClassifiers() as $classifier) {
            if ($classifier->classifies($call)) {
                return $classifier;
            }
        }

        return $this->ruleCalls;
    }

    /**
     * The call classifiers in the order they are tried.
     *
     * @return list<CallClassifier>
     */
    private function callClassifiers(): array
    {
        return [
            $this->journal,
            $this->sourceReaders,
            $this->shells,
            $this->find,
            $this->git,
            $this->wrappers,
            $this->ruleCalls,
        ];
    }

    /**
     * Whether a program name is empty.
     */
    private static function isBlank(string $name): bool
    {
        return $name === '';
    }
}
