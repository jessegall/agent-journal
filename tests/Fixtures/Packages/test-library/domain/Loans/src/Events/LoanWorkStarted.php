<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * The agent that has a loan had a turn with it.
 */
final readonly class LoanWorkStarted implements LoanEvent
{
    public function __construct(public string $loanId) {}
}
