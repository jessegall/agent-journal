<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * An agent was given the return of a loan.
 */
final readonly class LoanGiven implements LoanEvent
{
    /**
     * @param  string  $loanId
     * @param  string  $actorId
     * @param  int  $holderRevision
     * @param  bool  $needsWake  no when a brief already tells the agent
     */
    public function __construct(
        public string $loanId,
        public string $actorId,
        public int $holderRevision,
        public bool $needsWake = true,
    ) {}
}
