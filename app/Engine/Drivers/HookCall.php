<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Attributes\RawData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\Drivers\Dto\BesideTask;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\BackgroundEnd;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HookRoom;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Optional;

/**
 * A hook a driver called: its event, such as PreToolUse, the tool it is about when it is about one, the shell command
 * when that tool is the shell, and the payload.
 */
final readonly class HookCall
{
    /**
     * The payload keys the hook relay adds with what the driver's context reader found.
     */
    private const string CONTEXT_TOKENS = 'journal_context_tokens';

    private const string CONTEXT_WINDOW = 'journal_context_window';

    private const string CONTEXT_PERCENT = 'journal_context_percent';

    /**
     * The payload keys the hook relay adds with what the driver reported of the subscription.
     */
    private const string SUBSCRIPTION = 'journal_subscription';

    /**
     * The limits of the subscription.
     */
    private const string USAGE_LIMITS = 'journal_usage_limits';

    /**
     * The payload key the hook relay adds with the Git branch of the folder the agent works in.
     */
    private const string BRANCH = 'journal_branch';

    /**
     * How far the agent's own copy lies behind, as the hook script counted it.
     */
    private const string LAG = 'journal_lag';

    /**
     * The payload key the hook relay adds at the start of a session with the texts of the manifests of the project.
     */
    private const string MANIFESTS = 'journal_manifests';

    /**
     * The payload key the hook relay adds with why an agent started a panic.
     */
    private const string PANIC = 'journal_panic';

    /**
     * The payload fields that name the model, as the driver itself or the journal's relay fills them.
     */
    private const array MODEL_FIELDS = ['journal_model', 'model'];

    /**
     * The payload key the hook relay adds with the model that wrote the newest answer in the driver's own record.
     */
    private const string ANSWERING_MODEL = 'journal_answering_model';

    /**
     * The payload key the hook relay adds with how hard the model thinks, for a hook that does not name it itself.
     */
    private const string EFFORT = 'journal_effort';

    /**
     * The payload key the hook relay adds with after how many tokens the driver compacts, 0 when it chooses that itself.
     */
    private const string COMPACT_WINDOW = 'journal_compact_window';

    /**
     * The payload key the hook relay adds with whether a person interrupted the last turn, as yes or no.
     */
    private const string INTERRUPTED = 'journal_interrupted';

    /**
     * The payload key the hook relay adds with what the agent wrote in the answer the call belongs to.
     */
    private const string TEXTS = 'journal_texts';

    /**
     * The payload key of the ids of the prompts the driver sent itself on a schedule.
     */
    private const string SCHEDULED_PROMPTS = 'journal_scheduled_prompts';

    /**
     * The payload key of the ids of the messages the driver wrote down as given to the agent.
     */
    private const string SHOWN_MESSAGES = 'journal_shown_messages';

    /**
     * The payload key and value a session start carries when it follows a compaction.
     */
    private const string SESSION_SOURCE = 'source';

    private const string COMPACTION_SOURCE = 'compact';

    /**
     * The payload key of why a session ended, and the reasons after which the same driver goes on in another one.
     */
    private const string END_REASON = 'reason';

    private const array REASONS_TO_GO_ON = ['resume', 'clear'];

    /**
     * The payload keys of the tool call's id and of the tool's answer.
     */
    private const string TOOL_USE_ID = 'tool_use_id';

    /**
     * The payload key of the native agent whose tool the call is about.
     */
    private const string NATIVE_ID = 'agent_id';

    /**
     * The payload key and the value of a driver that runs every tool without the user's permission.
     */
    private const string PERMISSION_MODE = 'permission_mode';

    /**
     * The mode without permissions.
     */
    private const string UNRESTRICTED_MODE = 'bypassPermissions';

    private const string TOOL_RESPONSE = 'tool_response';

    /**
     * The field that holds the blocks of an answer a server gave.
     */
    private const string CONTENT = 'content';

    /**
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  ToolType  $toolType
     * @param  list<string>  $targetFiles  the files the call changes, from the root of the project; one outside it whole
     * @param  bool  $isFailedTool  whether the call reports a tool that failed
     * @param  bool  $isMovedToBackground  whether the driver moved the shell command to the background
     * @param  list<BackgroundEnd>  $backgroundEnds  the ends of background commands the driver reported
     * @param  list<string>  $refusedCallIds  the driver's ids of earlier calls that never ran, as they were refused
     * @param  bool  $canHoldStop  whether the journal can keep the agent of the run at work when it wants to stop
     * @param  list<string>  $loadedTools  the journal's tools the call loaded or used, by the journal's own names
     * @param  Option<string>  $toolName  the tool the call is about; none for a call about no tool
     * @param  Option<ShellCall>  $shellCall
     * @param  Option<string>  $toolSummary  the few words of the tool's input that say what the call does
     * @param  Option<string>  $stoppedBackgroundId  the driver's id of the background command just stopped
     * @param  Option<string>  $hookId  the journal's id for the hook request, if it has one
     * @param  Option<string>  $runId  the driver run the call came from, if known
     * @param  bool  $isToolSearch  whether the tool only finds other tools for the driver, so nothing is done with it yet
     * @param  list<string>  $filePaths  the files and folders a tool that reads or changes them is given, as named
     * @param  Option<list<string>>  $givenTextKeys  the texts the agent got with the response that was given before; none while the call still waits for one
     * @param  list<WrappedSegmentData>  $givenSegments  the parts of its shell line that run in the wrapper since that response
     * @param  HookDecision  $givenDecision  what the response that was given before decided; neutral without one
     * @param  Option<CarbonInterface>  $cameAt  when it reached the journal; none for one that is handled at once
     * @param  list<ToolFailure>  $toolFailures  results reported without a finish hook
     * @param  Option<string>  $question  what the driver itself asks its user with the tool, in the terminal
     * @param  HookRoom  $room  what the texts of its answer may take together
     * @param  list<BesideTask>  $besideTasks  what the driver runs beside the turn that stops
     * @param  list<string>  $givenRefusalKeys  of the refusals it was shown with that response
     */
    public function __construct(
        public string $event,
        #[RawData('the hook of a driver as it came in')]
        public array $payload,
        public ToolType $toolType,
        public array $targetFiles = [],
        public bool $isFailedTool = false,
        public bool $isMovedToBackground = false,
        public array $backgroundEnds = [],
        public array $refusedCallIds = [],
        public bool $canHoldStop = true,
        public array $loadedTools = [],
        public Option $toolName = new None(),
        public Option $shellCall = new None(),
        public Option $toolSummary = new None(),
        public Option $stoppedBackgroundId = new None(),
        public Option $hookId = new None(),
        public Option $runId = new None(),
        public bool $isToolSearch = false,
        public array $filePaths = [],
        public Option $givenTextKeys = new None(),
        public array $givenSegments = [],
        public HookDecision $givenDecision = HookDecision::Neutral,
        public Option $cameAt = new None(),
        public array $toolFailures = [],
        public Option $question = new None(),
        public HookRoom $room = new HookRoom(),
        public array $besideTasks = [],
        public array $givenRefusalKeys = [],
    ) {}

    /**
     * A call of the hook type about no tool, the way a driver sends a session start.
     */
    public static function ofHookType(HookType $hookType): self
    {
        return new self($hookType->value, [], ToolType::Other);
    }

    /**
     * The id a driver gave a tool call, as it gave it; none for a missing id, one that is not text, or a blank one.
     *
     * @param  mixed  $value
     * @return Option<string>
     */
    public static function driverId(mixed $value): Option
    {
        return Option::fromValue($value)->filter(self::isDriverId(...));
    }

    /**
     * The call as one that came from the driver run.
     */
    public function fromRun(string $runId, bool $canHoldStop = true): self
    {
        return clone ($this, [
            'runId' => new Some($runId),
            'canHoldStop' => $canHoldStop,
        ]);
    }

    /**
     * The call with all the room of an answer, for one more walk over the states.
     */
    public function withEmptyRoom(): self
    {
        return clone ($this, ['room' => new HookRoom()]);
    }

    /**
     * The call without the texts the driver says were written before that moment, such as the closing words of the run
     * before this one. A text of an unknown time stays.
     */
    public function withoutTextsBefore(CarbonInterface $moment): self
    {
        $reported = $this->reportedTexts();
        $texts = array_filter($reported, $this->isNewSince(?, $moment));

        if ($texts === $reported) {
            return $this;
        }

        return clone ($this, [
            'payload' => [
                ...$this->payload,
                self::TEXTS => array_values($texts),
            ],
        ]);
    }

    /**
     * The call as one that got its response before, with the texts the agent got then, the parts of its shell line that
     * run in the wrapper and what was decided.
     *
     * @param  list<string>  $textKeys  as the rules of the states named them
     * @param  list<WrappedSegmentData>  $segments
     * @param  HookDecision  $decision
     * @param  list<string>  $refusalKeys  of the refusals it was shown
     * @return self
     */
    public function withGivenResponse(
        array $textKeys,
        array $segments = [],
        HookDecision $decision = HookDecision::Neutral,
        array $refusalKeys = [],
    ): self {
        return clone ($this, [
            'givenRefusalKeys' => $refusalKeys,
            'givenTextKeys' => new Some($textKeys),
            'givenSegments' => $segments,
            'givenDecision' => $decision,
        ]);
    }

    /**
     * Whether the call got its response before, so nothing about it is decided any more.
     */
    public function hasResponse(): bool
    {
        return $this->givenTextKeys->isDefined();
    }

    /**
     * Whether the agent got texts with the response that was given before.
     */
    public function hasGivenTexts(): bool
    {
        return $this->givenTextKeys->filterNot(static fn (array $keys): bool => $keys === [])->isDefined();
    }

    /**
     * The call with the background work reported by its driver.
     *
     * @param  bool  $isMovedToBackground
     * @param  list<BackgroundEnd>  $backgroundEnds
     * @param  Option<string>  $stoppedBackgroundId
     * @return self
     */
    public function withBackgroundWork(
        bool $isMovedToBackground,
        array $backgroundEnds,
        Option $stoppedBackgroundId = new None(),
    ): self {
        return clone ($this, [
            'isMovedToBackground' => $isMovedToBackground,
            'backgroundEnds' => $backgroundEnds,
            'stoppedBackgroundId' => $stoppedBackgroundId,
        ]);
    }

    /**
     * The call with the earlier calls its driver refused to run after the journal allowed them.
     *
     * @param  list<string>  $driverCallIds
     * @return self
     */
    public function withRefusedCalls(array $driverCallIds): self
    {
        return clone ($this, ['refusedCallIds' => $driverCallIds]);
    }

    /**
     * The call as one whose tool only finds other tools for the driver.
     */
    public function asToolSearch(): self
    {
        return clone ($this, ['isToolSearch' => true]);
    }

    /**
     * Whether the agent goes on with work of its own, beside its answers in the journal: with any tool but one of the
     * journal, or one that only finds those.
     */
    public function isWork(): bool
    {
        return $this->toolType->isNot(ToolType::Journal) && ! $this->isToolSearch;
    }

    /**
     * Whether the call may be of the driver run: it came from it, or nothing says where it came from.
     */
    public function mayComeFrom(string $runId): bool
    {
        return $this->runId->map(static fn (string $callingId): bool => $callingId === $runId)->getOrElse(true);
    }

    /**
     * The call as one that reached the journal at that time, for one that is handled later.
     */
    public function withArrival(CarbonInterface $cameAt): self
    {
        return clone ($this, ['cameAt' => new Some($cameAt)]);
    }

    /**
     * When the call reached the journal: now for one that is handled at once.
     */
    public function arrivedAt(): CarbonInterface
    {
        return $this->cameAt->getOrElse(now());
    }

    /**
     * Whether the journal gave the call one of the ids.
     *
     * @param  list<string>  $hookIds
     * @return bool
     */
    public function isAmong(array $hookIds): bool
    {
        return $this->hookId->filter(in_array(?, $hookIds, true))->isDefined();
    }

    /**
     * The call with the id the journal gave it; a shell command it requests to run carries that id as its tool call's.
     */
    public function withHookId(string $hookId): self
    {
        $shellCall = $this->shellCall;

        if ($this->isOf(HookType::ToolRequested)) {
            $shellCall = $shellCall->map(static fn (ShellCall $shell): ShellCall => $shell->withToolCallId($hookId));
        }

        return clone ($this, [
            'hookId' => new Some($hookId),
            'shellCall' => $shellCall,
        ]);
    }

    /**
     * The call as one of a tool of the type; one that writes changes the file it names.
     */
    public function withToolType(ToolType $type): self
    {
        $file = $this->payload['tool_input'][ToolUse::FILE] ?? null;
        $files = $type->is(ToolType::Write) && is_string($file) ? [$file] : [];

        return clone ($this, [
            'toolType' => $type,
            'targetFiles' => $files,
        ]);
    }

    /**
     * The text the tool was given in the field; none when it was given no text there.
     *
     * @param  string  $field
     * @return Option<string>
     */
    public function inputText(string $field): Option
    {
        return Option::fromArraysValue($this->payload, 'tool_input')
            ->filter(is_array(...))
            ->flatMap(Option::fromArraysValue(?, $field))
            ->filter(is_string(...));
    }

    /**
     * Whether the call is of a tool of the journal that was given the value, such as the id of the message it opens:
     * alone, with its type before it, as in task:01J..., or in a list.
     */
    public function isJournalToolWith(string $value): bool
    {
        return Option::fromArraysValue($this->payload, 'tool_input')
            ->filter(fn (): bool => $this->toolType->is(ToolType::Journal))
            ->filter(is_array(...))
            ->filter(self::isAnyGiven(?, $value))
            ->isDefined();
    }

    /**
     * Whether the call is of a tool of the journal whose field of that name holds the value and nothing else.
     */
    public function isGivenAs(string $field, string $value): bool
    {
        $isValue = static fn (mixed $given): bool => $given === $value;

        return $this->toolType->is(ToolType::Journal)
            && Option::fromArraysValue($this->toolInput(), $field)->filter($isValue)->isDefined();
    }

    /**
     * Whether the driver wrote down that the agent got the message.
     */
    public function hasShown(string $messageId): bool
    {
        return Option::fromArraysValue($this->payload, self::SHOWN_MESSAGES)
            ->filter(is_array(...))
            ->filter(in_array($messageId, ?, true))
            ->isDefined();
    }

    /**
     * Whether the call reports this moment; false for an event the journal does not know.
     */
    public function isOf(HookType $hookType): bool
    {
        return HookType::tryFrom($this->event) === $hookType;
    }

    /**
     * Whether a session ended for another one the driver goes on in at once, such as a copy of it or an emptied one.
     */
    public function isSessionSwitch(): bool
    {
        $reason = $this->payload[self::END_REASON] ?? null;

        return $this->isOf(HookType::SessionEnded) && in_array($reason, self::REASONS_TO_GO_ON, true);
    }

    /**
     * Whether the call is about a tool of a native agent, not of the agent itself.
     */
    public function isNativeTool(): bool
    {
        return $this->isToolHook() && $this->isAboutNative();
    }

    /**
     * Whether the driver runs the tool without the user's permission, whatever the hook replies.
     */
    public function isUnrestricted(): bool
    {
        return ($this->payload[self::PERMISSION_MODE] ?? null) === self::UNRESTRICTED_MODE;
    }

    /**
     * Whether the call says how the driver asks for the user's permission.
     */
    public function namesPermissionMode(): bool
    {
        return isset($this->payload[self::PERMISSION_MODE]);
    }

    /**
     * Whether the hook is about a tool, before or after it runs.
     */
    private function isToolHook(): bool
    {
        return $this->isOf(HookType::ToolRequested) || $this->isOf(HookType::ToolFinished);
    }

    /**
     * Whether a native agent starts its session, such as again after its own context was compacted; the session of the
     * agent itself goes on.
     */
    public function isNativeStart(): bool
    {
        return $this->isOf(HookType::SessionStarted) && $this->isAboutNative();
    }

    /**
     * The id the driver gives the native agent the call is about; none for a call of the agent itself.
     *
     * @return Option<string>
     */
    public function nativeId(): Option
    {
        return self::driverId($this->payload[self::NATIVE_ID] ?? null);
    }

    /**
     * Whether the driver names a native agent in the call.
     */
    private function isAboutNative(): bool
    {
        return self::driverId($this->payload[self::NATIVE_ID] ?? null)->isDefined();
    }

    /**
     * Whether the agent requests a native agent from its driver with the call.
     */
    public function isNativeRequest(): bool
    {
        return $this->isOf(HookType::ToolRequested) && $this->toolType->is(ToolType::Agent);
    }

    /**
     * Whether a session ended for good after a person interrupted its last turn.
     */
    public function endsInterrupted(): bool
    {
        $isInterrupted = ($this->payload[self::INTERRUPTED] ?? null) === 'yes';

        return $isInterrupted && $this->isOf(HookType::SessionEnded) && ! $this->isSessionSwitch();
    }

    /**
     * Why the agent starts a panic with this call; none for any other call.
     *
     * @return Option<string>
     */
    public function panicReason(): Option
    {
        return Option::fromValue($this->payload[self::PANIC] ?? null)->filter(is_string(...));
    }

    /**
     * What the agent wrote so far in the answer the call belongs to, by the driver's id of each text; empty for a
     * driver that does not report it.
     *
     * @return array<string, string>
     */
    public function writtenTexts(): array
    {
        $texts = array_filter($this->reportedTexts(), self::isWrittenText(...));

        return array_column($texts, 'text', 'id');
    }

    /**
     * When the last of those texts was written, by the clock of the journal; none when the driver did not report it.
     *
     * @return Option<CarbonInterface>
     */
    public function writtenAt(): Option
    {
        $ages = [];

        foreach ($this->reportedTexts() as $text) {
            array_push($ages, ...self::ageOf($text));
        }

        if ($ages === []) {
            return new None();
        }

        $newestAge = max(0, min($ages));

        return new Some($this->arrivedAt()->toImmutable()->subMilliseconds($newestAge));
    }

    /**
     * The name of the skill the driver itself loads with this request; none for any other call.
     *
     * @return Option<string>
     */
    public function loadedSkill(): Option
    {
        return $this->toolSummary->filter(fn (): bool => $this->isSkillRequest());
    }

    /**
     * Whether the agent wants to load a skill.
     */
    private function isSkillRequest(): bool
    {
        return $this->isOf(HookType::ToolRequested) && $this->toolType->is(ToolType::Skill);
    }

    /**
     * The input the driver gave the tool; empty when it gave none.
     *
     * @return array<string, mixed>
     */
    public function toolInput(): array
    {
        return (array) ($this->payload['tool_input'] ?? []);
    }

    /**
     * The name the driver reported the hook under, else the one it came in as.
     */
    public function reportedEvent(): string
    {
        return $this->payload['hook_event_name'] ?? $this->event;
    }

    /**
     * The folder the driver works in, as its hook reports it; none when it reports none.
     *
     * @return Option<string>
     */
    public function workingFolder(): Option
    {
        $folder = $this->payload['cwd'] ?? null;

        return Option::fromValue($folder)->filter(is_string(...));
    }

    /**
     * The shell command of the call; none when the call is not about the shell.
     *
     * @return Option<string>
     */
    public function shellCommand(): Option
    {
        return $this->shellCall->map(static fn (ShellCall $shell): string => $shell->command);
    }

    /**
     * The command a tool of the journal is to start as a process; none for any other call.
     *
     * @return Option<string>
     */
    public function processCommand(): Option
    {
        return Option::fromArraysValue($this->payload, 'tool_input')
            ->filter(fn (mixed $input): bool => $this->toolType->is(ToolType::Journal) && is_array($input))
            ->flatMap(Option::fromArraysValue(?, 'command'))
            ->filter(is_string(...));
    }

    /**
     * The shell line the call asks to run, by the program's own shell or as a process; none for any other call.
     *
     * @return Option<string>
     */
    public function requestedLine(): Option
    {
        foreach ($this->shellCommand() as $line) {
            return new Some($line);
        }

        return Option::fromArraysValue($this->payload, 'tool_input')
            ->filter(is_array(...))
            ->flatMap(Option::fromArraysValue(?, 'command'))
            ->filter(is_string(...));
    }

    /**
     * The words of the prompt as a text; empty for a call without one.
     */
    public function promptWords(): string
    {
        return (string) $this->promptText();
    }

    /**
     * The prompt text the user sent; null when the call carries none.
     */
    public function promptText(): mixed
    {
        return $this->payload['prompt'] ?? null;
    }

    /**
     * Whether the prompt is one the driver sent itself on a schedule, such as a cron job, and nobody typed.
     */
    public function isScheduledPrompt(): bool
    {
        $scheduled = $this->payload[self::SCHEDULED_PROMPTS] ?? null;

        return is_array($scheduled) && in_array($this->payload['prompt_id'] ?? null, $scheduled, true);
    }

    /**
     * The agent's last message before it stopped; null when the call carries none.
     */
    public function closingWords(): mixed
    {
        return $this->payload['last_assistant_message'] ?? null;
    }

    /**
     * The stop-hook flag the driver sent; false when it sent none.
     */
    public function isAfterRefusedStop(): bool
    {
        return ($this->payload['stop_hook_active'] ?? null) === true;
    }

    /**
     * The name of the model the driver runs on; none when it does not report one.
     *
     * @return Option<string>
     */
    public function reportedModel(): Option
    {
        foreach (self::MODEL_FIELDS as $field) {
            $name = $this->payload[$field] ?? null;

            if (is_string($name) && Option::fromValue($name)->isDefined()) {
                return new Some($name);
            }
        }

        return new None();
    }

    /**
     * The model that did the newest work of the run: the one the driver's record names, else the one the driver says it
     * is set to; none when it says neither.
     *
     * @return Option<string>
     */
    public function runningModel(): Option
    {
        $answering = Option::fromArraysValue($this->payload, self::ANSWERING_MODEL)->filter(is_string(...));

        return $answering->orElse($this->reportedModel());
    }

    /**
     * The name of the effort the driver runs on; none when it does not report one.
     *
     * @return Option<string>
     */
    public function reportedEffort(): Option
    {
        $level = is_array($this->payload['effort'] ?? null) ? $this->payload['effort']['level'] ?? null : null;

        return Option::fromValue($level ?? $this->payload[self::EFFORT] ?? null)->filter(is_string(?));
    }

    /**
     * After how many tokens the driver compacts its context, 0 when it chooses that itself; none when it does not say so.
     *
     * @return Option<int>
     */
    public function reportedCompactWindow(): Option
    {
        return Option::fromValue($this->payload[self::COMPACT_WINDOW] ?? null)
            ->filter(static fn (mixed $window): bool => is_int($window) && $window >= 0);
    }

    /**
     * The Git branch the agent works on, or the short commit of a copy on none; none outside Git.
     *
     * @return Option<string>
     */
    public function workingBranch(): Option
    {
        $branch = $this->payload[self::BRANCH] ?? null;

        if (! is_string($branch)) {
            return new None();
        }

        return Option::fromValue($branch);
    }

    /**
     * How far the agent's own copy of the project lies behind the branch it was made from; none outside such a copy.
     *
     * @return Option<CopyLagData>
     */
    public function copyLag(): Option
    {
        return CopyLagData::ofHook($this->payload[self::LAG] ?? null);
    }

    /**
     * The texts of the files in which the project declares its commands, by the name of the file.
     *
     * @return array<string, string>
     */
    public function projectManifests(): array
    {
        $manifests = Option::fromArraysValue($this->payload, self::MANIFESTS)->filter(is_array(...));

        foreach ($manifests as $texts) {
            return array_filter($texts, is_string(...));
        }

        return [];
    }

    /**
     * How full the agent's context is, in whole percent of its window: as the driver reported it against the window
     * the user set, else worked out from the tokens in use and the window; none when the call carries neither.
     *
     * @return Option<int>
     */
    public function contextPercent(): Option
    {
        $tokenPercent = $this->tokenPercent();

        return $this->reportedPercent()->orElse($tokenPercent);
    }

    /**
     * At how many tokens the agent's context is full: as the driver reported, else worked out from the tokens in use and how
     * full it says that is; none when the call carries neither.
     *
     * @return Option<int>
     */
    public function contextWindow(): Option
    {
        $tokens = Option::fromValue($this->payload[self::CONTEXT_TOKENS] ?? null)->filter(is_int(...));
        $percent = $this->reportedPercent()->filter(static fn (int $reported): bool => $reported > 0);

        $workedOut = $percent->flatMap(self::windowFrom(?, $tokens));

        return $this->reportedWindow()->orElse($workedOut);
    }

    /**
     * At how many tokens the driver says the context is full: the size its user chose or it was started with, or the
     * window of its model.
     *
     * @return Option<int>
     */
    public function reportedWindow(): Option
    {
        return Option::fromValue($this->payload[self::CONTEXT_WINDOW] ?? null)->filter(is_int(...));
    }

    /**
     * How much of the account's subscription is used, as the driver reported it when the agent stopped or finished a tool;
     * none at any other moment, or without a report.
     *
     * @return Option<RecordUsageLimitsData>
     */
    public function usageReport(): Option
    {
        if (! $this->isOf(HookType::StopRequested) && ! $this->isOf(HookType::ToolFinished)) {
            return new None();
        }

        $subscription = Option::fromArraysValue($this->payload, self::SUBSCRIPTION)->getOrCall(Optional::create(...));

        return Option::fromArraysValue($this->payload, self::USAGE_LIMITS)
            ->map(self::usageLimitsOf(...))
            ->map(RecordUsageLimitsData::new(?, $subscription));
    }

    /**
     * The limits the hook relay read from the driver.
     *
     * @param  list<array{window_minutes: int, used_percent: float|int, resets_at: int, model?: string}>  $limits
     * @return list<UsageLimitData>
     */
    private static function usageLimitsOf(array $limits): array
    {
        return array_map(self::usageLimitOf(...), $limits);
    }

    /**
     * One limit the hook relay read from the driver.
     *
     * @param  array{window_minutes: int, used_percent: float|int, resets_at: int, model?: string}  $limit
     * @return UsageLimitData
     */
    private static function usageLimitOf(array $limit): UsageLimitData
    {
        $model = Option::fromValue($limit['model'] ?? null);

        return UsageLimitData::ofReport($limit['window_minutes'], $limit['used_percent'], $limit['resets_at'], $model);
    }

    /**
     * The id the driver gave the tool call the hook is about; none for a hook about no tool call, or a blank id.
     *
     * @return Option<string>
     */
    public function toolUseId(): Option
    {
        return self::driverId($this->payload[self::TOOL_USE_ID] ?? null);
    }

    /**
     * The text the tool answered with: the answer itself, or its text blocks joined; none before the tool answered.
     *
     * @return Option<string>
     */
    public function responseText(): Option
    {
        $response = $this->payload[self::TOOL_RESPONSE] ?? null;

        if (is_string($response)) {
            return new Some($response);
        }

        $texts = array_column(self::blocksOf($response), 'text');

        return Option::fromValue(implode($texts));
    }

    /**
     * Whether the call reports the start or the end of a compaction.
     */
    public function isOfCompaction(): bool
    {
        return $this->isOf(HookType::CompactionStarted) || $this->isOf(HookType::CompactionFinished);
    }

    /**
     * Whether the call starts a session again right after its context was compacted.
     */
    public function isAfterCompaction(): bool
    {
        return ($this->payload[self::SESSION_SOURCE] ?? null) === self::COMPACTION_SOURCE;
    }

    /**
     * The texts the hook relay added to the call, as it sent them.
     *
     * @return array<array-key, mixed>
     */
    private function reportedTexts(): array
    {
        $reported = $this->payload[self::TEXTS] ?? null;

        if (is_array($reported)) {
            return $reported;
        }

        return [];
    }

    /**
     * Whether the text was written at that moment or later, or the driver does not say when.
     */
    private function isNewSince(mixed $text, CarbonInterface $moment): bool
    {
        return self::ageOf($text)
            ->filter(fn (int $age): bool => $this->arrivedAt()->toImmutable()->subMilliseconds($age)->lessThan($moment))
            ->isEmpty();
    }

    /**
     * How long before the call the text was written, in milliseconds; none when the driver does not say. The scripts of a
     * driver that started before an update give whole seconds.
     *
     * @param  mixed  $text
     * @return Option<int>
     */
    private static function ageOf(mixed $text): Option
    {
        if (! is_array($text)) {
            return new None();
        }

        $milliseconds = Option::fromArraysValue($text, 'millisecondsAgo')->filter(is_int(...));
        $seconds = Option::fromArraysValue($text, 'secondsAgo')->filter(is_int(...));

        return $milliseconds->orElse($seconds->map(static fn (int $age): int => $age * 1000));
    }

    /**
     * Whether the value is a text with its id.
     */
    private static function isWrittenText(mixed $text): bool
    {
        return is_string($text['id'] ?? null) && is_string($text['text'] ?? null);
    }

    /**
     * The percent the driver reported itself, when it did.
     *
     * @return Option<int>
     */
    private function reportedPercent(): Option
    {
        $reported = $this->payload[self::CONTEXT_PERCENT] ?? null;

        if (! $this->isNumber($reported)) {
            return None::create();
        }

        return Some::create((int) $reported);
    }

    /**
     * The percent of its window the context's tokens fill, when the driver reported both.
     *
     * @return Option<int>
     */
    private function tokenPercent(): Option
    {
        $tokens = $this->payload[self::CONTEXT_TOKENS] ?? null;
        $window = $this->payload[self::CONTEXT_WINDOW] ?? null;

        if ($this->isUnusableSize($tokens, $window)) {
            return None::create();
        }

        return Some::create(new ContextUsage($tokens, $window)->percent());
    }

    /**
     * Whether the reported value is a whole or a decimal number.
     *
     * @param  mixed  $reported
     *
     * @phpstan-assert-if-false !=int $reported
     *
     * @return bool
     */
    private function isNumber(mixed $reported): bool
    {
        return is_int($reported) || is_float($reported);
    }

    /**
     * Whether the token count or the window is no whole number, or the window is not above zero.
     *
     * @param  mixed  $tokens
     * @param  mixed  $window
     *
     * @phpstan-assert-if-false =int $tokens
     * @phpstan-assert-if-false =int $window
     *
     * @return bool
     */
    private function isUnusableSize(mixed $tokens, mixed $window): bool
    {
        return ! is_int($tokens) || ! is_int($window) || $window <= 0;
    }

    /**
     * Whether the value is text with more than blanks in it.
     */
    private static function isDriverId(mixed $value): bool
    {
        return is_string($value) && Option::fromValue(trim($value))->isDefined();
    }

    /**
     * The blocks of a tool's answer: the answer itself, or its content for a driver that gives a server's answer whole;
     * none for an answer that holds no list of blocks.
     *
     * @param  mixed  $response
     * @return list<mixed>
     */
    private static function blocksOf(mixed $response): array
    {
        $blocks = $response[self::CONTENT] ?? $response;

        if (is_array($blocks) && array_is_list($blocks)) {
            return $blocks;
        }

        return [];
    }

    /**
     * Whether the input holds the value, alone or in one of its lists.
     *
     * @param  array<array-key, mixed>  $input
     * @param  string  $value
     * @return bool
     */
    private static function isAnyGiven(array $input, string $value): bool
    {
        return array_any($input, self::isGivenOrListed(?, $value));
    }

    /**
     * Whether what was given is the value, or a list that holds it.
     */
    private static function isGivenOrListed(mixed $given, string $value): bool
    {
        if (is_array($given)) {
            return array_any($given, self::isValue(?, $value));
        }

        return self::isValue($given, $value);
    }

    /**
     * Whether what was given is the value, alone or with its type before it.
     */
    private static function isValue(mixed $given, string $value): bool
    {
        return is_string($given) && ($given === $value || str_ends_with($given, ":{$value}"));
    }

    /**
     * The size of the window the percentage and the tokens held give.
     *
     * @param  int  $reported
     * @param  Option<int>  $tokens
     * @return Option<int>
     */
    private static function windowFrom(int $reported, Option $tokens = new None()): Option
    {
        return $tokens->map(static fn (int $held): int => intdiv($held * 100, $reported));
    }
}
