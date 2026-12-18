<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Engine\Options\Option;

/**
 * One JSON-RPC message the Codex app server wrote, read by the questions the run puts to it.
 */
final readonly class AppServerMessage
{
    /**
     * The id.
     */
    private const string ID = 'id';

    /**
     * The method.
     */
    private const string METHOD = 'method';

    /**
     * The item completed.
     */
    private const string ITEM_COMPLETED = 'item/completed';

    /**
     * The turn completed.
     */
    private const string TURN_COMPLETED = 'turn/completed';

    /**
     * The token usage updated.
     */
    private const string TOKEN_USAGE_UPDATED = 'thread/tokenUsage/updated';

    /**
     * The thread tokens.
     */
    private const array THREAD_TOKENS = [
        'params',
        'tokenUsage',
        'total',
        'totalTokens',
    ];

    /**
     * The last tokens.
     */
    private const array LAST_TOKENS = [
        'params',
        'tokenUsage',
        'last',
        'totalTokens',
    ];

    /**
     * The thread id.
     */
    private const array THREAD_ID = [
        'result',
        'thread',
        'id',
    ];

    /**
     * The item type.
     */
    private const array ITEM_TYPE = [
        'params',
        'item',
        'type',
    ];

    /**
     * The item text.
     */
    private const array ITEM_TEXT = [
        'params',
        'item',
        'text',
    ];

    /**
     * The turn status.
     */
    private const array TURN_STATUS = [
        'params',
        'turn',
        'status',
    ];

    /**
     * The completed status.
     */
    private const string COMPLETED_STATUS = 'completed';

    public function __construct(private JsonLine $line) {}

    /**
     * Makes a message from one line.
     */
    public static function of(JsonLine $line): self
    {
        return new self($line);
    }

    /**
     * The message the run reads when the program has ended.
     */
    public static function empty(): self
    {
        return new self(JsonLine::fromArray([]));
    }

    /**
     * Whether the message answers the request with this id.
     */
    public function isResponseTo(string $id): bool
    {
        return $this->line->isTextAt($id, self::ID);
    }

    /**
     * The id of the thread an answer names; none when it names none.
     *
     * @return Option<string>
     */
    public function threadId(): Option
    {
        return $this->line->text(...self::THREAD_ID);
    }

    /**
     * Whether the message says an agent message finished.
     */
    public function isAgentMessage(): bool
    {
        $isItem = $this->line->isTextAt(self::ITEM_COMPLETED, self::METHOD);

        $agentMessage = __('core.drivers.codex.app_server_message.agent_message');

        return $isItem && $this->line->isTextAt($agentMessage, ...self::ITEM_TYPE);
    }

    /**
     * The text of a finished agent message; none for a message without words.
     *
     * @return Option<string>
     */
    public function agentText(): Option
    {
        return $this->line->text(...self::ITEM_TEXT);
    }

    /**
     * Whether the message reports the thread's token usage.
     */
    public function isTokenUsage(): bool
    {
        return $this->line->isTextAt(self::TOKEN_USAGE_UPDATED, self::METHOD);
    }

    /**
     * The tokens the whole thread has used so far.
     */
    public function threadTokens(): int
    {
        return $this->line->number(...self::THREAD_TOKENS);
    }

    /**
     * The tokens the thread's last model request used.
     */
    public function lastTokens(): int
    {
        return $this->line->number(...self::LAST_TOKENS);
    }

    /**
     * Whether the message says the turn is over.
     */
    public function isTurnCompleted(): bool
    {
        return $this->line->isTextAt(self::TURN_COMPLETED, self::METHOD);
    }

    /**
     * Whether the finished turn hasSucceeded.
     */
    public function isTurnSuccessful(): bool
    {
        return $this->line->isTextAt(self::COMPLETED_STATUS, ...self::TURN_STATUS);
    }
}
