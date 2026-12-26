<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\HookResponse;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;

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
     */
    public function __construct(
        public string $hookId,
        public string $runId,
        public array $payload,
        public HookResponse $response,
        public array $textKeys = [],
        public array $segments = [],
    ) {}
}
