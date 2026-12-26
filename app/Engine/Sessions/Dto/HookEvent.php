<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\Dto\ShellLine;

/**
 * A hook that got its response and still has to be handled.
 */
final readonly class HookEvent
{
    /**
     * @param  string  $hookId  the id the journal gave the call
     * @param  string  $runId
     * @param  array<string, mixed>  $payload  as the driver sent it
     * @param  HookResponse  $response
     * @param  list<string>  $textKeys  of the texts the agent got with the response, as the rules of its states named them
     * @param  list<WrappedSegmentData>  $segments  the parts of its shell line that run in the wrapper
     * @param  Option<HookWait>  $wait  how long the agent waited for the response; none when that was counted already
     * @param  Option<ShellLine>  $line  its shell line as the program that answered it read it; none for a tool without one
     */
    public function __construct(
        public string $hookId,
        public string $runId,
        public array $payload,
        public HookResponse $response,
        public array $textKeys = [],
        public array $segments = [],
        public Option $wait = new None(),
        public Option $line = new None(),
    ) {}
}
