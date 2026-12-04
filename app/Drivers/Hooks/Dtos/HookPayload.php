<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Dtos;

use App\Agents\Exceptions\UnreadablePayload;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\SessionStarted;
use App\Data\Validation\ExternalId;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Drivers\Hooks\Enums\HookEvent;
use App\Drivers\Hooks\Enums\ToolOutcome;
use App\Drivers\Hooks\TextOrArrayRule;
use App\Drivers\Inputs\Data\SessionStartDetails;
use App\Drivers\Inputs\Dtos\CompactionDetails;
use App\Sessions\Enums\SessionEndReason;
use App\Support\Inputs\Data\DriverToolInput;
use App\Support\Inputs\Dtos\HookIdentity;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * The JSON a Claude Code or Codex hook sends on standard input. Fields that belong to some events only are Optional,
 * and reading one that is missing refuses the call by name instead of guessing a value.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class HookPayload extends Dto
{
    /**
     * @param  array<string, mixed>|Optional  $toolInput
     * @param  array<string, mixed>|Optional  $toolResponse
     */
    public function __construct(
        public readonly string $hookEventName,
        #[ExternalId('the driver')]
        public readonly string $sessionId,
        public readonly string|Optional $source = new Optional(),
        public readonly string|Optional $prompt = new Optional(),
        public readonly string|Optional $toolName = new Optional(),
        public readonly array|Optional $toolInput = new Optional(),
        public readonly array|string|Optional|null $toolResponse = new Optional(),
        public readonly bool|Optional $stopHookActive = new Optional(),
        public readonly string|Optional $reason = new Optional(),
        #[ExternalId('the driver')]
        public readonly string|Optional $agentId = new Optional(),
        // The tokens the agent's context holds, added by the journal's relay from the transcript's last lines.
        public readonly int|Optional $journalContextTokens = new Optional(),
        // The tokens that context holds at most, when the driver's reader found them beside the usage.
        public readonly int|Optional $journalContextWindow = new Optional(),
        #[ExternalId('the driver')]
        public readonly string|Optional $promptId = new Optional(),
        #[ExternalId('the driver')]
        public readonly string|Optional $turnId = new Optional(),
        #[Max(80)]
        public readonly string|Optional $error = new Optional(),
        #[Max(1024)]
        public readonly string|Optional $transcriptPath = new Optional(),
        #[Max(1024)]
        public readonly string|Optional $cwd = new Optional(),
        public readonly string|Optional|null $lastAssistantMessage = new Optional(),
        #[ExternalId('the driver')]
        public readonly string|Optional|null $toolUseId = new Optional(),
    ) {}

    /**
     * Claude Code sends the tool's response as an object and Codex as the text the tool printed, so it is checked as
     * one or the other: the rules inferred from its two types would ask it to be both.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return ['tool_response' => ['sometimes', 'nullable', new TextOrArrayRule()]];
    }

    /**
     * The agent's last words in the turn that stops, as its driver sends them with the stop; empty when it wrote
     * nothing.
     */
    public function closingWords(): string
    {
        if (is_string($this->lastAssistantMessage)) {
            return trim($this->lastAssistantMessage);
        }

        return '';
    }

    /**
     * The driver's own id of the prompt this call belongs to: Claude Code's prompt_id, Codex's turn_id. Null when the driver sent none; the journal never invents one.
     */
    public function nativePromptId(): string|null
    {
        return match (true) {
            is_string($this->promptId) => $this->promptId,
            is_string($this->turnId) => $this->turnId,
            default => null,
        };
    }

    /**
     * Whether the call comes from inside a driver's own native child, which carries the child's agent id.
     */
    /**
     * The hook with how full the context is, when the relay read the tokens it holds: measured on the window the
     * reader found, or on the driver's own window when it found none.
     */
    public function measured(HookIdentity $hook, int $driverWindowTokens): HookIdentity
    {
        if (! is_int($this->journalContextTokens)) {
            return $hook;
        }

        $window = is_int($this->journalContextWindow) ? $this->journalContextWindow : $driverWindowTokens;
        $percent = min(100, intdiv($this->journalContextTokens * 100, max(1, $window)));

        return $hook->measured($percent);
    }

    /**
     * What a SessionStart is to the agent: a context compacted when its source says compact, otherwise a session start.
     */
    public function startInput(HookIdentity $hook): ContextCompacted|SessionStarted
    {
        if ($this->startSource() === ContextStartType::Compact) {
            return new ContextCompacted($hook, new CompactionDetails($hook->hookId));
        }

        return new SessionStarted($hook, $this->startDetails());
    }

    public function isFromNativeChild(): bool
    {
        return is_string($this->agentId) && $this->agentId !== '';
    }

    /**
     * Whether the call is about to run one of the named tools.
     *
     * @param  list<string>  $toolNames
     */
    public function callsAnyOf(array $toolNames): bool
    {
        $isToolCall = $this->event()->map(fn (HookEvent $event) => $event->isToolCall())->getOrElse(false);

        return $isToolCall && is_string($this->toolName) && in_array($this->toolName, $toolNames, true);
    }

    /**
     * The conversation a session start entered: its id, why it started and the transcript file the driver named for
     * it, when it named one.
     */
    public function startDetails(): SessionStartDetails
    {
        $transcriptPath = is_string($this->transcriptPath) ? $this->transcriptPath : null;

        return new SessionStartDetails($this->sessionId, $this->startSource(), $transcriptPath);
    }

    /**
     * The folder the driver works in, against which a tool's relative paths are read; the file system root when the
     * driver named none, so nothing relative is read as safe.
     */
    public function workFolder(): string
    {
        if (is_string($this->cwd)) {
            return $this->cwd;
        }

        return '/';
    }

    public function isSessionStart(): bool
    {
        return $this->event()->map(fn (HookEvent $event) => $event->isSessionStart())->getOrElse(false);
    }

    /**
     * The native event the call was sent for; none for an event the journal maps for no driver.
     *
     * @return Option<HookEvent>
     */
    public function event(): Option
    {
        return Option::fromValue(HookEvent::tryFrom($this->hookEventName));
    }

    public function promptText(): string
    {
        return $this->required($this->prompt, 'prompt');
    }

    public function toolNameText(): string
    {
        return $this->required($this->toolName, 'tool_name');
    }

    public function errorText(): string
    {
        return is_string($this->error) ? $this->error : '';
    }

    public function reasonText(): string
    {
        return $this->required($this->reason, 'reason');
    }

    /**
     * Why the session ended, read from the reason both drivers send on SessionEnd.
     */
    public function endReason(): SessionEndReason
    {
        return match ($this->reasonText()) {
            'clear' => SessionEndReason::Clear,
            'logout' => SessionEndReason::Logout,
            'prompt_input_exit' => SessionEndReason::Exit,
            'other' => SessionEndReason::Other,
            default => throw UnreadablePayload::forValue('reason', $this->reasonText()),
        };
    }

    /**
     * Why the context starts, read from the source both drivers send on SessionStart; they call a start startup.
     */
    public function startSource(): ContextStartType
    {
        $source = $this->required($this->source, 'source');

        return match ($source) {
            'startup' => ContextStartType::Start,
            'resume' => ContextStartType::Resume,
            'clear' => ContextStartType::Clear,
            'compact' => ContextStartType::Compact,
            default => throw UnreadablePayload::forValue('source', $source),
        };
    }

    public function isAfterRefusedStop(): bool
    {
        return $this->stopHookActive === true;
    }

    /**
     * @throws UnreadablePayload
     */
    public function toolArguments(): DriverToolInput
    {
        if ($this->toolInput instanceof Optional) {
            throw UnreadablePayload::missing('tool_input');
        }

        return new DriverToolInput($this->toolInput);
    }

    /**
     * The first of the named tool arguments that holds text.
     */
    public function argument(string ...$names): string
    {
        return $this->toolArguments()->firstText(...$names);
    }

    /**
     * Whether the tool failed: Claude Code answers with an object that may say is_error, Codex with the tool's text,
     * which starts with its exit code when the tool reports one.
     */
    public function toolOutcome(): ToolOutcome
    {
        if (is_string($this->toolResponse)) {
            $exitCode = preg_match('/^Exit code: (\d+)/', $this->toolResponse, $match) === 1 ? (int) $match[1] : 0;

            if ($exitCode === 0) {
                return ToolOutcome::Succeeded;
            }

            return ToolOutcome::Failed;
        }

        $response = is_array($this->toolResponse) ? $this->toolResponse : [];

        $isError = ($response['is_error'] ?? false) === true || ($response['success'] ?? true) === false;

        if ($isError) {
            return ToolOutcome::Failed;
        }

        return ToolOutcome::Succeeded;
    }

    /**
     * The text a finished tool printed: Codex sends it as the response itself, Claude Code as the response's stdout.
     */
    public function printedText(): string
    {
        if (is_string($this->toolResponse)) {
            return $this->toolResponse;
        }

        $response = is_array($this->toolResponse) ? $this->toolResponse : [];
        $stdout = $response['stdout'] ?? '';

        return is_string($stdout) ? $stdout : '';
    }

    private function required(string|Optional $hookField, string $field): string
    {
        if ($hookField instanceof Optional) {
            throw UnreadablePayload::missing($field);
        }

        return $hookField;
    }
}
