<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

/**
 * A loan was created.
 */
final readonly class LoanCreated implements LoanEvent
{
    public function __construct(public string $loanId) {}
}
