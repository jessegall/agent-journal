<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing;

use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Comparing\Data\LineReadingData;
use App\Engine\Shell\Comparing\Data\ReadingQuestionData;
use App\Engine\Shell\Comparing\Data\SegmentEffectData;
use App\Engine\Shell\Comparing\Data\SegmentReadingData;
use App\Engine\Shell\Contracts\LineWrapper;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Models\LearnedClassification;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\ShellDialect;

/**
 * Writes down how PHP reads a line, in the form in which the program that answers hooks gives its reading.
 */
final readonly class LineReadingWriter
{
    public function __construct(
        private ShellLineReader $reader,
        private CommandClassifier $classifier,
        private SegmentShape $shapes,
        private LineWrapper $wrapper,
    ) {}

    /**
     * The question that has the program read the same line, with the actions agents gave for the commands in it.
     */
    public function questionOf(string $command, ShellDialect $dialect): ReadingQuestionData
    {
        $learned = [];

        foreach ($this->reader->read($command, $dialect)->segments as $segment) {
            foreach ($this->shapeOf($segment) as $shape) {
                foreach (LearnedClassification::query()->forShape($shape)->option() as $given) {
                    $learned[$shape] = array_column($given->givenActions(), 'value');
                }
            }
        }

        return ReadingQuestionData::from([
            'command' => $command,
            'dialect' => $dialect,
            'learned' => $learned,
        ]);
    }

    /**
     * How PHP reads the line of the question.
     */
    public function readingOf(ReadingQuestionData $question): LineReadingData
    {
        $startedAt = hrtime(true);
        $line = $this->reader->read($question->command, $question->dialect);
        $does = $this->classifier->classify($line);
        $wrapped = $this->wrapper->wrap($line, $question->fillsSecrets, $question->marksLine);
        $microseconds = intdiv(hrtime(true) - $startedAt, 1000);

        return LineReadingData::from([
            'outcome' => $line->outcome->value,
            'segments' => array_map($this->segmentOf($line, ?, ?), $line->segments, $does->segments),
            'actions' => self::namesOf($does->actions()),
            'isKnown' => $does->isKnown(),
            'isReadOnly' => $does->isReadOnly(),
            'wrapped' => self::numbered($wrapped->source, array_column($wrapped->segments, 'id')),
            'microseconds' => $microseconds,
        ]);
    }

    /**
     * One command of the line with what it does.
     */
    private function segmentOf(ShellLine $line, CommandSegment $segment, SegmentClassification $does): SegmentReadingData
    {
        $dynamic = array_filter($segment->arguments, self::isDynamic(...));

        return SegmentReadingData::from([
            'start' => $segment->span->start,
            'end' => $segment->span->end,
            'program' => self::programOf($segment),
            'arguments' => array_map(self::textOf($line, ?), $segment->arguments),
            'dynamicArguments' => array_keys($dynamic),
            'join' => $segment->join->value,
            'shape' => $this->shapeOf($segment),
            'does' => self::effectOf($does),
        ]);
    }

    /**
     * What a command does, by the names of its actions and reasons.
     */
    private static function effectOf(SegmentClassification $does): SegmentEffectData
    {
        return SegmentEffectData::from([
            'actions' => self::namesOf($does->actions),
            'unresolved' => array_column($does->unresolved, 'value'),
            'tools' => $does->tools,
            'isReadOnly' => $does->isReadOnly(),
        ]);
    }

    /**
     * The command without its values; none when it runs no program that is written out.
     *
     * @param  CommandSegment  $segment
     * @return Option<string>
     */
    private function shapeOf(CommandSegment $segment): Option
    {
        return self::programOf($segment)->map(basename(?))->map($this->shapes->of($segment, ?));
    }

    /**
     * The program the command runs as it was written; none when that is an empty text or only known once the line runs.
     *
     * @param  CommandSegment  $segment
     * @return Option<string>
     */
    private static function programOf(CommandSegment $segment): Option
    {
        return $segment->programName()->flatMap(Option::fromValue(...));
    }

    /**
     * Whether the argument is only known once the line runs.
     */
    private static function isDynamic(Argument $argument): bool
    {
        return $argument->literal()->isEmpty();
    }

    /**
     * The text the program gets for the argument, or the one in the line when that is only known once it runs.
     */
    private static function textOf(ShellLine $line, Argument $argument): string
    {
        $written = $argument->span->slice($line->source);

        return $argument->literal()->getOrElse($written);
    }

    /**
     * The names of the actions, in their fixed order.
     *
     * @param  list<Action>  $actions
     * @return list<string>
     */
    private static function namesOf(array $actions): array
    {
        return array_column(Action::ordered($actions), 'value');
    }

    /**
     * The wrapped line with <1> in the place of its first id, and so on.
     *
     * @param  string  $wrapped
     * @param  list<string>  $ids
     * @return string
     */
    private static function numbered(string $wrapped, array $ids): string
    {
        foreach ($ids as $index => $id) {
            $number = $index + 1;
            $wrapped = str_replace($id, "<{$number}>", $wrapped);
        }

        return $wrapped;
    }
}
