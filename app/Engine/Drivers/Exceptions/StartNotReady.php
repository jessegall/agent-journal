<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The start of an agent has to wait for something it needs.
 */
abstract class StartNotReady extends DomainRefusal
{
    /**
     * How many seconds to retry. None when an event tells the journal that the start can go on.
     *
     * @return Option<int>
     */
    abstract public function secondsUntilReady(): Option;

    /**
     * The step of the start that is waiting.
     */
    abstract public function step(): StartStep;

    /**
     * The name of who holds what the start waits for; none when nobody does.
     *
     * @return Option<string>
     */
    public function holderName(): Option
    {
        return new None();
    }
}
