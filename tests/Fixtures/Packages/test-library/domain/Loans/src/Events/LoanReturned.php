<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * The book of a loan came back.
 */
final readonly class LoanReturned implements LoanEvent
{
    public function __construct(public string $loanId, public string $actorId) {}
}
