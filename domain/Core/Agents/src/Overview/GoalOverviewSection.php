<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Overview\Contracts\CountedOverviewSection;
use App\Engine\Overview\Dto\OverviewText;
use App\Engine\Overview\ShortList;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\States\GoalDirectionState;
use Domain\Core\Agents\States\ReplyDuringTurnState;
use Domain\Core\Agents\Support\GoalSourceCall;
use Domain\Core\Agents\Support\HeldGoalOrder;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Illuminate\Support\Str;
use Override;

/**
 * The goals of an agent in its overview as one list: what it owes first, then the work it holds, also what waits.
 */
final readonly class GoalOverviewSection implements CountedOverviewSection
{
    /**
     * The most characters of a reason to wait that a line takes.
     */
    private const int REASON_LIMIT = 200;

    public function __construct(
        private Journal $journal,
        private RequiredGoals $required,
        private RequiredGoalWriter $writer,
        private KnownFrameReader $frames,
        private Settings $settings,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.goals_heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 1070;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->textFor($actor)->lines;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textFor(Actor $actor): OverviewText
    {
        $duties = $this->required->of($actor->actorId());
        $goals = $this->goalsBeside($actor->actorId(), $duties);
        $heading = __('agents.overview.goals', ['count' => count($duties) + count($goals)]);

        return new OverviewText($this->priority(), $heading, $this->linesOf($actor->actorId(), $duties, $goals));
    }

    /**
     * The goals the actor holds, without those a duty already stands for.
     *
     * @param  string  $actorId
     * @param  list<RequiredGoalItem>  $duties
     * @return list<GoalItem>
     */
    private function goalsBeside(string $actorId, array $duties): array
    {
        $covered = [];

        foreach ($duties as $duty) {
            foreach ($duty->record as $record) {
                $covered[$record->toText()] = true;
            }
        }

        $kinds = [];

        foreach ($this->journal->extensions()->implementing(GoalItemSource::class)->make() as $source) {
            $held = GoalSourceCall::answerOr(fn (): array => $source->items([$actorId]), []);

            $kinds[] = collect(GoalItem::needed($held))
                ->reject(static fn (GoalItem $goal): bool => isset($covered[$goal->record->toText()]))
                ->values()
                ->all();
        }

        return HeldGoalOrder::of($kinds);
    }

    /**
     * The first lines of the list, and one that counts the others and names the tools that list them.
     *
     * @param  string  $actorId
     * @param  list<RequiredGoalItem>  $duties
     * @param  list<GoalItem>  $goals
     * @return list<string>
     */
    private function linesOf(string $actorId, array $duties, array $goals): array
    {
        $shownDuties = array_slice($duties, 0, ShortList::LIMIT);
        $shownGoals = array_slice($goals, 0, ShortList::LIMIT - count($shownDuties));

        $dutyLines = $this->dutyLines($actorId, $shownDuties);
        $lines = array_merge($dutyLines, array_map(self::goalLine(...), $shownGoals));

        $leftOut = count($duties) + count($goals) - count($shownDuties) - count($shownGoals);

        if ($leftOut === 0) {
            return $lines;
        }

        $tools = self::listingToolsOf(array_slice($goals, count($shownGoals)));

        if (count($duties) > count($shownDuties)) {
            array_unshift($tools, IndexMessagesTool::NAME);
        }

        $names = implode(', ', array_unique($tools));

        return [...$lines, trans_choice('agents.overview.goals_left_out', $leftOut, ['tools' => $names])];
    }

    /**
     * The lines of what the agent owes, each with the tool uses it has left for it.
     *
     * @param  string  $actorId
     * @param  list<RequiredGoalItem>  $duties
     * @return list<string>
     */
    private function dutyLines(string $actorId, array $duties): array
    {
        if ($duties === []) {
            return [];
        }

        $spent = [];

        foreach ($this->frames->heldBy(GoalDirectionState::class, [$actorId]) as $direction) {
            $spent = $direction->spent;
        }

        $limit = $this->settings->numberOf(ReplyDuringTurnState::TOOL_USES_BEFORE_REPLYING);
        $lines = [];

        foreach ($this->writer->whatOfEach($duties) as $duty) {
            $item = $duty->item;

            $line = __('agents.overview.goals_duty', [
                'what' => Str::ucfirst($duty->what),
                'inbox' => $item->inboxId,
                'message' => $item->messageId,
            ]);

            if ($item->isCounted) {
                $left = max(0, $limit - ($spent[$item->inboxId] ?? $item->usedToolUses));
                $line = trans_choice('agents.overview.goals_uses_left', $left, ['duty' => $line]);
            }

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * The tools that list the records of the goals, of those that name one.
     *
     * @param  list<GoalItem>  $goals
     * @return list<string>
     */
    private static function listingToolsOf(array $goals): array
    {
        $tools = [];

        foreach ($goals as $goal) {
            foreach ($goal->listingTool as $tool) {
                $tools[] = $tool;
            }
        }

        return $tools;
    }

    /**
     * The line of work the agent holds: its name, what it is at and its priority.
     */
    private static function goalLine(GoalItem $goal): string
    {
        $values = [
            'name' => $goal->label->getOrElse($goal->named(GoalItem::NAME_PLACE)),
            'record' => $goal->record->toText(),
            'priority' => $goal->priority,
        ];

        foreach ($goal->waitReason as $reason) {
            $state = Str::limit(Str::squish($reason), self::REASON_LIMIT);

            return self::lineWithState($values, $state);
        }

        foreach ($goal->status as $state) {
            return self::lineWithState($values, $state);
        }

        return __('agents.overview.goals_work', $values);
    }

    /**
     * The line of work that says what it is at.
     *
     * @param  array<string, int|string>  $values
     * @param  string  $state
     * @return string
     */
    private static function lineWithState(array $values, string $state): string
    {
        $values['state'] = $state;

        return __('agents.overview.goals_work_with_state', $values);
    }
}
