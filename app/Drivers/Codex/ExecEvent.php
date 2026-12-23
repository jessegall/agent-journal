<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Engine\Options\Option;

/**
 * One event `codex exec` printed as a JSON line, read through its own methods.
 */
final readonly class ExecEvent
{
    /**
     * The type.
     */
    private const string TYPE = 'type';

    /**
     * The thread started.
     */
    private const string THREAD_STARTED = 'thread.started';

    /**
     * The thread id.
     */
    private const string THREAD_ID = 'thread_id';

    /**
     * The item completed.
     */
    private const string ITEM_COMPLETED = 'item.completed';

    /**
     * The item.
     */
    private const string ITEM = 'item';

    /**
     * The agent message.
     */
    private const string AGENT_MESSAGE = 'agent_message';

    /**
     * The text.
     */
    private const string TEXT = 'text';

    /**
     * The turn completed.
     */
    private const string TURN_COMPLETED = 'turn.completed';

    /**
     * The turn failed.
     */
    private const string TURN_FAILED = 'turn.failed';

    /**
     * The error.
     */
    private const string ERROR = 'error';

    /**
     * The message.
     */
    private const string MESSAGE = 'message';

    /**
     * The usage.
     */
    private const string USAGE = 'usage';

    /**
     * The input tokens.
     */
    private const string INPUT_TOKENS = 'input_tokens';

    /**
     * The output tokens.
     */
    private const string OUTPUT_TOKENS = 'output_tokens';

    public function __construct(private JsonLine $line) {}

    /**
     * Makes an event from one line.
     */
    public static function fromText(string $text): self
    {
        return new self(JsonLine::fromText($text));
    }

    /**
     * Whether the event says the thread started.
     */
    public function isThreadStarted(): bool
    {
        return $this->line->isTextAt(self::THREAD_STARTED, self::TYPE);
    }

    /**
     * The id of the thread the call runs in; none when the event names none.
     *
     * @return Option<string>
     */
    public function threadId(): Option
    {
        return $this->line->text(self::THREAD_ID);
    }

    /**
     * Whether the event is a finished agent message.
     */
    public function isAgentMessage(): bool
    {
        $isItem = $this->line->isTextAt(self::ITEM_COMPLETED, self::TYPE);

        return $isItem && $this->line->isTextAt(self::AGENT_MESSAGE, self::ITEM, self::TYPE);
    }

    /**
     * The text of a finished agent message; none for a message without words.
     *
     * @return Option<string>
     */
    public function agentText(): Option
    {
        return $this->line->text(self::ITEM, self::TEXT);
    }

    /**
     * Whether the event says the turn completed.
     */
    public function isTurnCompleted(): bool
    {
        return $this->line->isTextAt(self::TURN_COMPLETED, self::TYPE);
    }

    /**
     * The tokens the completed turn used: its input, cached input included, and its output.
     */
    public function usedTokens(): int
    {
        $input = $this->line->number(self::USAGE, self::INPUT_TOKENS);
        $output = $this->line->number(self::USAGE, self::OUTPUT_TOKENS);

        return $input + $output;
    }

    /**
     * The same tokens; none when one of the counts is not there.
     *
     * @return Option<int>
     */
    public function measuredTokens(): Option
    {
        return $this->line->sumAt([self::INPUT_TOKENS, self::OUTPUT_TOKENS], self::USAGE);
    }

    /**
     * Whether the event says the turn failed.
     */
    public function isTurnFailed(): bool
    {
        return $this->line->isTextAt(self::TURN_FAILED, self::TYPE);
    }

    /**
     * Whether the event ends the turn, completed or failed.
     */
    public function isTurnEnd(): bool
    {
        return $this->isTurnCompleted() || $this->isTurnFailed();
    }

    /**
     * The message of a failed turn's error; none when the error has none.
     *
     * @return Option<string>
     */
    public function failureMessage(): Option
    {
        return $this->line->text(self::ERROR, self::MESSAGE);
    }
}
