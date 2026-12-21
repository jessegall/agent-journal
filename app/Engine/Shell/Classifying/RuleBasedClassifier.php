<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\CallClassifiers\AssignmentClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\FindCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\GitCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\JournalCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\RuleCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\ShellCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\SourceReaderCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\VersionCallClassifier;
use App\Engine\Shell\Classifying\CallClassifiers\WrapperCallClassifier;
use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\ClassificationRuleSet;
use App\Engine\Shell\Classifying\Dto\LineClassification;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use Override;

/**
 * Classifies a shell line by the classification rules the journal ships: each segment's program is classified by the first
 * call classifier that reads it, and the line's redirects and background jobs add their own actions.
 */
final readonly class RuleBasedClassifier implements Contracts\CommandClassifier
{
    public function __construct(
        private ClassificationRuleSet $rules,
        private RedirectClassifier $redirects,
        private LineSyntax $syntax,
        private AssignmentClassifier $assignments,
        private ShellLineReader $reader,
        private JournalCallClassifier $journal,
        private SourceReaderCallClassifier $sourceReaders,
        private ShellCallClassifier $shells,
        private FindCallClassifier $find,
        private GitCallClassifier $git,
        private WrapperCallClassifier $wrappers,
        private RuleCallClassifier $ruleCalls,
        private VersionCallClassifier $versions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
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

        if ($line->outcome->isNot(LineOutcome::Complete)) {
            $unreadable = SegmentClassification::unknownWithoutProgram(UnresolvedReason::UnsupportedSyntax);

            return new LineClassification([$unreadable], []);
        }

        return $this->classifyLineAt($line, $depth);
    }

    /**
     * What a command does, its program first, or unknown past the depth limit.
     *
     * @param  list<Argument>  $command
     * @param  int  $depth
     * @return SegmentClassification
     */
    public function classifyCommand(array $command, int $depth): SegmentClassification
    {
        if (ShellLimit::Depth->isPassedBy($depth)) {
            return SegmentClassification::unknownWithoutProgram(UnresolvedReason::UnsupportedSyntax);
        }

        $name = $command[0]->literal()->filterNot(self::isBlank(...));

        if ($name->isEmpty()) {
            return SegmentClassification::unknownWithoutProgram(UnresolvedReason::UnresolvedExecutable);
        }

        $call = $this->callOf($name->get(), array_slice($command, 1), $depth);

        return $this->callClassifierFor($call)->classify($call);
    }

    /**
     * The call of the program written as a name or a path.
     *
     * @param  string  $written
     * @param  list<Argument>  $arguments
     * @param  int  $depth
     * @return ProgramCall
     */
    private function callOf(string $written, array $arguments, int $depth): ProgramCall
    {
        $name = basename($written);
        $isNamedByPath = $name !== $written;
        $program = $this->rules->programNamed($name);
        $ownArguments = $this->rules->withoutLeadingOptions($program, $arguments);

        return new ProgramCall($program, $ownArguments, $isNamedByPath, $depth, $this);
    }

    /**
     * What a line does at a depth: its segments, and the actions of its redirects and background jobs.
     */
    private function classifyLineAt(ShellLine $line, int $depth): LineClassification
    {
        $segments = [];

        foreach ($line->segments as $segment) {
            $segments[] = $this->classifySegment($segment, $depth);
        }

        return new LineClassification($segments, $this->syntax->actionsOf($line));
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

        $command = [$segment->program->get(), ...$segment->arguments];

        return $this->classifyCommand($command, $depth)->withUnresolved($unresolved);
    }

    /**
     * The reasons a segment's assignments and redirects leave.
     *
     * @param  CommandSegment  $segment
     * @return list<UnresolvedReason>
     */
    private function unresolvedAround(CommandSegment $segment): array
    {
        $unresolved = [];

        foreach ($segment->assignments as $assignment) {
            foreach ($assignment->literal() as $literal) {
                $variable = explode('=', $literal, 2)[0];

                array_push($unresolved, ...$this->assignments->unresolvedOf($variable));
            }
        }

        foreach ($segment->redirects as $redirect) {
            array_push($unresolved, ...$this->redirects->unresolvedOf($redirect));
        }

        return $unresolved;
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
            $this->versions,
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
        return Option::fromValue($name)->isEmpty();
    }
}
