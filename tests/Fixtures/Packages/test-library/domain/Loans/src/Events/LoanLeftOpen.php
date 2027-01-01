<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * The agent that has a loan ended its turn without returning it.
 */
final readonly class LoanLeftOpen implements LoanEvent
{
    public function __construct(public string $loanId, public string $actorId) {}
}
