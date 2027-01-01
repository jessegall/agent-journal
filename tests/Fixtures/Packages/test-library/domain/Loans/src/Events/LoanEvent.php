<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a loan.
 */
interface LoanEvent extends BusMessage
{
    public string $loanId { get; }
}
