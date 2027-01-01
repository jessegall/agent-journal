<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use RuntimeException;
use Throwable;

/**
 * A driver that did not take up the earlier conversation, before it got a prompt.
 */
final class SessionNotResumed extends DomainRefusal
{
    /**
     * The driver ended or opened another conversation, with its reason as the exception behind this one.
     *
     * @param  Option<string>  $words
     * @return self
     */
    public static function byDriver(Option $words = new None()): self
    {
        return new self(
            'driver_start.session_not_resumed',
            __('core.engine.drivers.session_not_resumed.by_driver'),
            previous: $words->map(static fn (string $reason): RuntimeException => new RuntimeException($reason)),
        );
    }

    /**
     * The driver's reason for refusing; none when it gave none.
     *
     * @return Option<string>
     */
    public function driverWords(): Option
    {
        return Option::fromValue($this->getPrevious())->map(static fn (Throwable $cause): string => $cause->getMessage());
    }
}
