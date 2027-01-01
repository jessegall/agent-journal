<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * A loan was freed for another agent to have.
 */
final readonly class LoanReleased implements LoanEvent
{
    public function __construct(public string $loanId) {}
}
