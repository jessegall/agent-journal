<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Dto;

use Acme\TestLibrary\Loans\Mcp\Tools\IndexLoansTool;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\GoalItem;

/**
 * A held loan as a goal of its holder, active unless it is paused.
 */
final class LoanGoal extends JournalDto
{
    public function __construct(public readonly GoalItem $item) {}

    /**
     * The goal of the loan.
     */
    public static function of(Loan $loan): self
    {
        $values = [
            'title' => $loan->title,
            'id' => $loan->id,
        ];

        $label = __('test_library_loans.goal.label', $values);
        $brief = __('test_library_loans.goal.brief', $values);
        $sentence = self::promptFor($loan);
        $waitReason = $loan->pause_reason->map(strval(...));
        $ownerActorId = $loan->requester_actor_id->map(strval(...));

        $item = new GoalItem(
            actorId: $loan->holder_actor_id->get(),
            record: RecordReference::to(Loan::class, $loan->id),
            goal: $loan,
            holderRevision: $loan->holder_revision,
            sentence: $sentence,
            name: $loan->title,
            priority: $loan->priority(),
            isActive: $loan->pause_reason->isEmpty(),
            label: new Some($label),
            brief: new Some($brief),
            waitReason: $waitReason,
            restartWords: new Some($sentence),
            ownerActorId: $ownerActorId,
            listingTool: new Some(IndexLoansTool::NAME),
        );

        return new self($item);
    }

    /**
     * What the holder is told to do about the loan.
     */
    public function instruction(): string
    {
        return $this->item->instruction();
    }

    /**
     * The sentence that asks for the return, with a place for the title.
     */
    private static function promptFor(Loan $loan): string
    {
        return __('test_library_loans.prompts.return_loan', [
            'title' => GoalItem::NAME_PLACE,
            'id' => $loan->id,
        ]);
    }
}
