<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;

/**
 * The run of a child agent that is about to start on the user's machine, with the key its hooks and tools report with.
 */
final class OpenedLocalRun extends JournalDto
{
    /**
     * @param  DriverRunContract  $run
     * @param  Option<string>  $token  none when the program that takes the start made its own
     */
    public function __construct(public readonly DriverRunContract $run, public readonly Option $token = new None()) {}
}
