<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\ToolType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A hook a program called: its event, such as PreToolUse, the tool it is about when it is about one, the shell command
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
     * The payload key and value a session start carries when it follows a compaction.
     */
    private const string SESSION_SOURCE = 'source';

    private const string COMPACTION_SOURCE = 'compact';

    /**
     * @param  Option<ShellCall>  $shellCall
     * @param  array<string, mixed>  $payload
     * @param  Option<string>  $toolSummary  the few words of the tool's input that say what the call does
     */
    public function __construct(
        public string $event,
        public string $toolName,
        public Option $shellCall,
        public array $payload,
        public ToolType $toolType,
        public Option $toolSummary,
    ) {}

    /**
     * The folder the program works in, as its hook reports it; none when it reports none.
     *
     * @return Option<string>
     */
    public function workingFolder(): Option
    {
        $folder = $this->payload['cwd'] ?? null;

        return Option::fromValue(is_string($folder) ? $folder : null);
    }

    /**
     * The shell command of the call; null when the call is not about the shell.
     */
    public function shellCommand(): string|null
    {
        return $this->shellCall->map(static fn (ShellCall $shell): string => $shell->command)->getOrElse(null);
    }

    /**
     * The prompt text the user sent; null when the call carries none.
     */
    public function promptText(): mixed
    {
        return $this->payload['prompt'] ?? null;
    }

    /**
     * The agent's last message before it stopped; null when the call carries none.
     */
    public function closingWords(): mixed
    {
        return $this->payload['last_assistant_message'] ?? null;
    }

    /**
     * The stop-hook flag the program sent; false when it sent none.
     */
    public function isAfterRefusedStop(): bool
    {
        return ($this->payload['stop_hook_active'] ?? null) === true;
    }

    /**
     * How full the agent's context is, in whole percent of its window: as the program reported it against the window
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
     * Whether the call starts a session again right after its context was compacted.
     */
    public function isAfterCompaction(): bool
    {
        return ($this->payload[self::SESSION_SOURCE] ?? null) === self::COMPACTION_SOURCE;
    }

    /**
     * The percent the program reported itself, when it did.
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
     * The percent of its window the context's tokens fill, when the program reported both.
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

        $percent = intdiv($tokens * 100, $window);

        return Some::create($percent);
    }

    /**
     * Whether the reported value is a whole or a decimal number.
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
     * @phpstan-assert-if-false =int $tokens
     * @phpstan-assert-if-false =int $window
     *
     * @return bool
     */
    private function isUnusableSize(mixed $tokens, mixed $window): bool
    {
        return ! is_int($tokens) || ! is_int($window) || $window <= 0;
    }
}
