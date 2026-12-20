<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\States\StateReceiver;
use App\Engine\States\WalkResult;

/**
 * Something a state yields that changes what the walk answers, beside the states and messages it yields.
 */
interface WalkEffect
{
    /**
     * Adds itself to the result of the walk, for the receiver that yielded it.
     */
    public function addTo(WalkResult $result, StateReceiver $receiver): void;
}
