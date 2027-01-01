<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use RuntimeException;

/**
 * A turn the driver itself ended as failed after it took the prompt.
 */
final class TurnFailed extends RuntimeException
{
    /**
     * @param  RunOrigin  $origin  the run the turn worked in
     * @param  bool  $hasWorked  whether the turn wrote something or used a tool before
     * @param  Option<string>  $words  why, as the driver said it; none when it said nothing
     * @param  Option<string>  $refusedAccountId  the account whose sign-in the provider refused; none when it did not
     */
    public function __construct(
        public readonly RunOrigin $origin,
        public readonly bool $hasWorked = false,
        public readonly Option $words = new None(),
        public readonly Option $refusedAccountId = new None(),
    ) {
        parent::__construct("The driver ended the turn of run {$origin->runId} as failed.");
    }
}
