<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The end of a shell command its driver moved to the background, as the driver reports it to the agent.
 */
final readonly class BackgroundEnd
{
    /**
     * @param  string  $driverCallId  the driver's id of the tool call that ran the command
     * @param  string  $summary  what the driver says of its end
     * @param  bool  $isStopped  whether the driver stopped it, so programs it started may still run
     * @param  Option<int>  $exitCode  none when the notice names no code
     */
    public function __construct(
        public string $driverCallId,
        public string $summary,
        public bool $isStopped,
        public Option $exitCode = new None(),
    ) {}
}
