<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\ShellCall;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Drivers\Subagents\NativeSubagentMessageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\BackgroundEnd;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * A running driver called one of its hooks: the run, its actor, the record it works for, the hook, its tool, the
 * shell command when the tool is the shell, the folder the run works in, the id the journal saved the call under and
 * what it decided.
 */
final readonly class HookCalled implements ChoosesItsGroups, DriverRunEvent, DriverRunShownEvent, DriverRunStateEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $event
     * @param  string  $hookId  the id the journal saved the call under
     * @param  HookDecision  $decision
     * @param  bool  $wasStopped  whether someone had asked the run to stop when the call came, also for the prompt that starts its next turn
     * @param  bool  $changesContext  whether the context is another percent full since the call, also right after a compaction
     * @param  Option<string>  $toolName  the tool the call is about; none for a call about no tool
     * @param  Option<ToolType>  $toolType  the sort of that tool
     * @param  Option<ShellCall>  $shell
     * @param  Option<string>  $detail  the few words of the tool's input that say what the call does
     * @param  Option<string>  $toolUseId  the id the driver gave the tool call, for any tool; it may be reused
     * @param  Option<string>  $response  the text the tool answered with, once it answered
     * @param  Option<string>  $workingFolder  the folder the run works in, when it is known
     * @param  Option<string>  $turnId  the turn of the run the call belongs to
     * @param  Option<NativeSubagentData>  $native  the native child the call reported starting or stopping
     * @param  Option<RecordUsageLimitsData>  $usageReport  how much of the account's subscription is used, at the end of a turn
     * @param  bool  $isNativeTool  whether a native agent uses the tool, not the agent itself
     * @param  Option<string>  $panicReason  why the agent starts a panic with the call
     * @param  Option<string>  $loadedSkill  the name of the skill the driver itself loads with the call
     * @param  bool  $isNativeRequest  whether the agent asks its driver for a native agent with the call
     * @param  Option<NativeSubagentMessageData>  $nativeMessage  what the agent and a native child of it wrote each other
     * @param  bool  $isMovedToBackground  whether the driver moved the tool's shell command to the background
     * @param  list<BackgroundEnd>  $backgroundEnds  the ends of background shell commands the driver tells of
     * @param  list<string>  $refusedCallIds  the driver's ids of earlier calls that never ran, as they were refused
     * @param  bool  $changesWhatShows
     * @param  bool  $changesTurn  whether a turn starts or ends with the call
     * @param  Option<string>  $stoppedBackgroundId  the driver's id of the background work the agent just stopped
     * @param  bool  $isFailedTool  whether the call reports a tool that failed
     * @param  Option<string>  $question  what the driver itself asks its user with the tool, in the terminal
     * @param  bool  $followsTool  whether the call before it in the run was about a tool as well
     * @param  Option<int>  $contextPercent  how full the context of the agent is since the call, in whole percent, when known
     * @param  bool  $isOnMachine  whether the driver runs on the machine of a user, not in a container of the journal
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $event,
        public string $hookId,
        public HookDecision $decision,
        public bool $wasStopped,
        public bool $changesContext,
        public Option $toolName = new None(),
        public Option $toolType = new None(),
        public Option $shell = new None(),
        public Option $detail = new None(),
        public Option $toolUseId = new None(),
        public Option $response = new None(),
        public Option $workingFolder = new None(),
        public Option $turnId = new None(),
        public Option $native = new None(),
        public Option $usageReport = new None(),
        public bool $isNativeTool = false,
        public Option $panicReason = new None(),
        public Option $loadedSkill = new None(),
        public bool $isNativeRequest = false,
        public Option $nativeMessage = new None(),
        public bool $isMovedToBackground = false,
        public array $backgroundEnds = [],
        public array $refusedCallIds = [],
        public bool $changesWhatShows = false,
        public bool $changesTurn = false,
        public Option $stoppedBackgroundId = new None(),
        public bool $isFailedTool = false,
        public Option $question = new None(),
        public bool $followsTool = false,
        public Option $contextPercent = new None(),
        public bool $isOnMachine = false,
    ) {}

    /**
     * Joins the group of changes that show of the agent only when the call changes what shows, and that of turns only when
     * a turn starts or ends; every other group always.
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return match ($group) {
            DriverRunShownEvent::class => $this->changesWhatShows,
            DriverRunStateEvent::class => $this->changesTurn,
            default => true,
        };
    }

    /**
     * Whether the agent requests to use a tool with this call.
     */
    public function isToolRequest(): bool
    {
        return HookType::tryFrom($this->event)->is(HookType::ToolRequested);
    }

    /**
     * Whether the call hands the driver its next prompt.
     */
    public function isPrompt(): bool
    {
        return HookType::PromptSubmitted->is(HookType::tryFrom($this->event));
    }

    /**
     * Whether the call reports that the turn stops.
     */
    public function isStop(): bool
    {
        return HookType::StopRequested->is(HookType::tryFrom($this->event));
    }

    /**
     * Whether the turn wanted to stop and was told to go on.
     */
    public function isRefusedStop(): bool
    {
        return $this->isStop() && $this->decision->isRefusal();
    }

    /**
     * Whether the call reports that the driver's session ended, and with it everything that ran in its foreground.
     */
    public function isSessionEnd(): bool
    {
        return HookType::SessionEnded->is(HookType::tryFrom($this->event));
    }

    /**
     * Whether the call reports that one of the driver's native children started or stopped.
     */
    public function isNativeLifecycle(): bool
    {
        return in_array($this->event, [HookType::NativeStarted->value, HookType::NativeStopped->value], true);
    }

    /**
     * Whether the call reports that a session of the driver started or was taken up.
     */
    public function isSessionStart(): bool
    {
        return HookType::SessionStarted->is(HookType::tryFrom($this->event));
    }

    /**
     * Whether the call reports that a tool finished.
     */
    public function isToolFinish(): bool
    {
        return HookType::ToolFinished->is(HookType::tryFrom($this->event));
    }
}
