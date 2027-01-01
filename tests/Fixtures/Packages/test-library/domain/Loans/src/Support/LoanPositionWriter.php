<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Support;

use Acme\TestLibrary\Loans\Dto\LoanGoal;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Actors\Contracts\ActorNameReader;
use Domain\Core\Agents\Contracts\GoalPositionReader;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalPosition;

/**
 * Writes what comes before each loan that an agent holds.
 */
final readonly class LoanPositionWriter
{
    public function __construct(private GoalPositionReader $positions, private ActorNameReader $names) {}

    /**
     * A line for each loan that has a position, in the order asked. A loan that is missing, has no holder or is not for
     * the viewer to read gets no line.
     *
     * @param  list<string>  $loanIds
     * @return list<string>
     */
    public function linesFor(array $loanIds): array
    {
        $goals = $this->goalsOf($loanIds);
        $positions = $this->positions->readMany(array_values($goals));
        $names = $this->namesOfHolders($goals);
        $lines = [];

        foreach ($goals as $key => $goal) {
            if (isset($positions[$key])) {
                $lines[] = self::lineOf($goal, $positions[$key], $names[$goal->actorId] ?? $goal->actorId);
            }
        }

        return $lines;
    }

    /**
     * The name of each agent that has one of the goals, by the agent.
     *
     * @param  array<string, GoalItem>  $goals
     * @return array<string, string>
     */
    private function namesOfHolders(array $goals): array
    {
        $holderIds = collect($goals)->map(static fn (GoalItem $goal): string => $goal->actorId)->values()->all();

        return $this->names->namesOf($holderIds);
    }

    /**
     * Those of the loans an agent holds as goals, by their record, in the order asked.
     *
     * @param  list<string>  $loanIds
     * @return array<string, GoalItem>
     */
    private function goalsOf(array $loanIds): array
    {
        $held = Loan::query()->whereKey($loanIds)->unreturned()->held()->get()->keyBy('id');
        $goals = [];

        foreach ($loanIds as $loanId) {
            foreach ($held->only([$loanId]) as $loan) {
                $goal = LoanGoal::of($loan)->item;

                $goals[$goal->record->toText()] = $goal;
            }
        }

        return $goals;
    }

    /**
     * The line of one loan.
     */
    private static function lineOf(GoalItem $goal, GoalPosition $position, string $holder): string
    {
        $line = trans_choice('test_library_loans.position.ahead', $position->ahead, [
            'name' => $goal->label->getOrElse($goal->name),
        ]);

        foreach ($position->current as $work) {
            $current = __('test_library_loans.position.current', [
                'holder' => $holder,
                'doing' => $work->doing,
            ]);

            return "{$line} · {$current}";
        }

        return "{$line}.";
    }
}
