<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\Dto\ShellLine;

/**
 * A hook that got its response and still has to be handled, or what came behind it: the report of a shell line that
 * ran, or a journal tool's refusal of a call whose hook was not recorded yet.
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
     * @param  list<string>  $refusalKeys  of the refusals the agent was shown, as the rules of its states named them
     * @param  Option<HookWait>  $wait  how long the agent waited for the response; none when that was counted already
     * @param  Option<ShellLine>  $line  its shell line as the program that answered it read it; none for a tool without one
     * @param  Option<RecordShellSegmentRunsData>  $report  how the parts of a shell line ran; none for a hook
     * @param  Option<ToolRefusalData>  $refusal  why a tool refused a call; none for a hook
     */
    public function __construct(
        public string $hookId,
        public string $runId,
        #[RawData('the hook of a driver as it came in')]
        public array $payload,
        public HookResponse $response,
        public array $textKeys = [],
        public array $segments = [],
        public array $refusalKeys = [],
        public Option $wait = new None(),
        public Option $line = new None(),
        public Option $report = new None(),
        public Option $refusal = new None(),
    ) {}

    /**
     * The report of a shell line that ran, which waits behind the hooks of its agent.
     */
    public static function ofLineReport(string $hookId, string $runId, RecordShellSegmentRunsData $report): self
    {
        return new self($hookId, $runId, [], HookResponse::neutral(), report: new Some($report));
    }

    /**
     * Whether its response gave the agent words, which may hold a message.
     */
    public function hasGivenWords(): bool
    {
        return $this->textKeys !== []
            || $this->refusalKeys !== []
            || $this->response->context->isDefined()
            || $this->response->reason->isDefined();
    }

    /**
     * A tool's refusal, which waits behind the hook of the call it refused.
     */
    public static function ofToolRefusal(string $hookId, string $runId, ToolRefusalData $refusal): self
    {
        return new self($hookId, $runId, [], HookResponse::neutral(), refusal: new Some($refusal));
    }

    /**
     * Whether it is a hook, and not something that waits behind one.
     */
    public function isHook(): bool
    {
        return $this->report->isEmpty() && $this->refusal->isEmpty();
    }
}
