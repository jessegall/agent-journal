<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Whoever asked for a loan to be returned no longer does.
 */
final readonly class LoanRequestCancelled implements LoanEvent
{
    /**
     * @param  string  $loanId
     * @param  Option<string>  $holderId  who had it
     */
    public function __construct(public string $loanId, public Option $holderId = new None()) {}
}
