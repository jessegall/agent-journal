<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Support;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\GoalCurrent;
use Domain\Core\Agents\Dto\GoalItem;

/**
 * What one aggregate query over the loans of some holders says about the targets asked for.
 */
final class LoanTally extends JournalDto
{
    /**
     * @param  array<string, mixed>  $columns  what the query gave
     * @param  array<string, int>  $holders  the number of each holder's columns
     */
    public function __construct(
        private readonly array $columns,
        private readonly array $holders,
    ) {}

    /**
     * Tallies the unreturned loans the holders can go on with.
     *
     * @param  list<string>  $holderIds
     * @param  list<GoalItem>  $targets
     * @param  list<string>  $covered
     * @return self
     */
    public static function of(array $holderIds, array $targets, array $covered): self
    {
        $columns = Loan::query()
            ->heldByAnyOf($holderIds)
            ->unreturned()
            ->wanted()
            ->tallied($holderIds, $targets, $covered)
            ->option()
            ->map(static fn (Loan $tallied): array => $tallied->getAttributes())
            ->getOrElse([]);

        return new self($columns, array_flip($holderIds));
    }

    /**
     * Whether the holder of the target can go on with it as a loan.
     */
    public function isHeld(int $target): bool
    {
        return (bool) $this->columns["held_{$target}"];
    }

    /**
     * How many loans come before the target.
     */
    public function aheadOf(int $target): int
    {
        return (int) $this->columns["ahead_{$target}"];
    }

    /**
     * The loan the holder is at.
     *
     * @param  string  $holderId
     * @return Option<GoalCurrent>
     */
    public function currentOf(string $holderId): Option
    {
        $number = $this->holders[$holderId];

        if (! isset($this->columns["id_{$number}"])) {
            return new None();
        }

        $id = (string) $this->columns["id_{$number}"];
        $name = __('test_library_loans.goal.label', ['title' => (string) $this->columns["title_{$number}"]]);

        return new Some(new GoalCurrent(
            RecordReference::to(Loan::class, $id),
            (int) $this->columns["priority_{$number}"],
            new Some($name),
        ));
    }
}
