<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The work on a loan was paused, or goes on again.
 */
final readonly class LoanPauseChanged implements LoanEvent
{
    /**
     * @param  string  $loanId
     * @param  Option<string>  $holderId  who has it
     */
    public function __construct(public string $loanId, public Option $holderId = new None()) {}
}
