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
     * @param  Option<string>  $output  the end of what it printed; none when the driver's file of it was not read
     */
    private function __construct(
        public string $driverCallId,
        public string $summary,
        public bool $isStopped,
        public Option $exitCode = new None(),
        public Option $output = new None(),
    ) {}

    /**
     * The end reported for a background shell command.
     *
     * @param  string  $driverCallId
     * @param  string  $summary
     * @param  bool  $isStopped
     * @param  Option<int>  $exitCode
     * @param  Option<string>  $output
     * @return self
     */
    public static function ofCommand(
        string $driverCallId,
        string $summary,
        bool $isStopped,
        Option $exitCode = new None(),
        Option $output = new None(),
    ): self {
        return new self($driverCallId, $summary, $isStopped, $exitCode, $output);
    }

    /**
     * What the command printed, or what the driver says of its end when that is not known.
     */
    public function shownOutput(): string
    {
        return $this->output->getOrElse($this->summary);
    }
}
