<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use LogicException;

/**
 * What a start driver decided for one start: the program, the account and what it keeps for itself.
 */
final class PreparedAgentStart extends JournalDto
{
    /**
     * @param  class-string<Driver>  $driver
     * @param  string  $accountId
     * @param  Option<JournalDto>  $details  what the driver needs again once the agent is there
     * @param  Option<string>  $placement  why the driver chose this place, when it had a choice
     */
    public function __construct(
        public readonly string $driver,
        public readonly string $accountId,
        public readonly Option $details = new None(),
        public readonly Option $placement = new None(),
    ) {}

    /**
     * What the driver kept for itself, which is of this class.
     *
     * @template TDetails of JournalDto
     *
     * @param  class-string<TDetails>  $class
     * @return TDetails
     */
    public function detailsFor(string $class): JournalDto
    {
        $missing = new LogicException("This start keeps no {$class}.");
        $details = $this->details->getOrThrow($missing);

        if (! $details instanceof $class) {
            throw $missing;
        }

        return $details;
    }
}
