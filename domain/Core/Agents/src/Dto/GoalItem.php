<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Goals\Contracts\Goal;
use App\Engine\Goals\GoalCondition;
use App\Engine\Goals\Priority;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Illuminate\Support\Str;

/**
 * One goal an agent has, as the domain of its record sees it now.
 */
final class GoalItem extends JournalDto
{
    /**
     * Where the name of the record stands in a sentence.
     */
    public const string NAME_PLACE = ':record_name';

    /**
     * The most characters of a name that a sentence takes.
     */
    private const int NAME_LIMIT = 200;

    /**
     * @param  string  $actorId  the agent that has it
     * @param  RecordReference  $record
     * @param  Goal  $goal  the record itself, which may say it is no longer needed
     * @param  int  $holderRevision  how often its holder changed
     * @param  string  $sentence  what the agent is told to do about it, with a place for the name
     * @param  string  $name  the name of the record, as whoever wrote it did
     * @param  int  $priority  the priority that counts
     * @param  bool  $isActive  whether the agent can go on with it now
     * @param  bool  $isInTesting  whether it is being tested, which makes it a goal of its own in reminders
     * @param  Option<string>  $label  how a short line names it, such as Task 17 · Check receipts
     * @param  Option<string>  $brief  the whole text of the work
     * @param  bool  $isInOverview  whether the overview of the agent shows the brief whole
     * @param  Option<string>  $readBrief  how to read a brief that is too long to give
     * @param  Option<string>  $readingTool  the tool of the journal that reads the record with its whole brief
     * @param  Option<string>  $waitReason  why the work on it is paused
     * @param  Option<string>  $restartWords  what an agent that dropped out is told; none when it is not started again
     * @param  Option<string>  $ownerActorId  on whose behalf it is done
     * @param  RestartRule  $rule  how often a dropped agent is started for it
     * @param  Option<string>  $status  the word a list names its state with, such as Started
     * @param  Option<string>  $listingTool  the tool of the journal that lists the records of this kind
     */
    public function __construct(
        public readonly string $actorId,
        public readonly RecordReference $record,
        public readonly Goal $goal,
        public readonly int $holderRevision,
        public readonly string $sentence,
        public readonly string $name,
        public readonly int $priority,
        public readonly bool $isActive,
        public readonly bool $isInTesting = false,
        public readonly Option $label = new None(),
        public readonly Option $brief = new None(),
        public readonly bool $isInOverview = false,
        public readonly Option $readBrief = new None(),
        public readonly Option $readingTool = new None(),
        public readonly Option $waitReason = new None(),
        public readonly Option $restartWords = new None(),
        public readonly Option $ownerActorId = new None(),
        public readonly RestartRule $rule = new RestartRule(),
        public readonly Option $status = new None(),
        public readonly Option $listingTool = new None(),
    ) {}

    /**
     * Those of the goals whose record still asks for them.
     *
     * @param  list<self>  $goals
     * @return list<self>
     */
    public static function needed(array $goals): array
    {
        return array_values(array_filter($goals, static fn (self $item): bool => GoalCondition::isMet($item->goal)));
    }

    /**
     * The sentence with the name of the record in it: in quotes, on one line and cut when too long.
     */
    public function instruction(): string
    {
        return $this->named($this->sentence);
    }

    /**
     * The sentence about the goal with the name of the record where its place stands.
     */
    public function named(string $sentence): string
    {
        $line = Str::squish(str_replace('"', "'", $this->name));
        $name = Str::substr($line, 0, self::NAME_LIMIT);

        return strtr($sentence, [self::NAME_PLACE => "\"{$name}\""]);
    }

    /**
     * Whether it is the same record, held as often.
     */
    public function isSameHolding(self $other): bool
    {
        return $this->record->equals($other->record) && $this->holderRevision === $other->holderRevision;
    }

    /**
     * Whether it is to be done before the other: critical first, then by priority.
     */
    public function comesBefore(self $other): bool
    {
        return $this->rank() < $other->rank();
    }

    /**
     * Its place among goals, the lower first.
     *
     * @return array{int, int, string, string}
     */
    private function rank(): array
    {
        return Priority::rankOf($this->priority, $this->record);
    }
}
