<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * Somebody asked for a loan to be returned.
 */
final readonly class LoanRequested implements LoanEvent
{
    public function __construct(public string $loanId) {}
}
