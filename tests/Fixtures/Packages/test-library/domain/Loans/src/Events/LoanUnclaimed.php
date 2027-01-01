<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * No agent qualifies for the return of a loan.
 */
final readonly class LoanUnclaimed implements LoanEvent
{
    public function __construct(public string $loanId) {}
}
