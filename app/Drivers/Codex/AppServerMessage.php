<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;

/**
 * One JSON-RPC message the Codex app server wrote, read by the questions the run asks of it.
 */
final readonly class AppServerMessage
{
    private const string ID = 'id';

    private const string METHOD = 'method';

    private const string ITEM_COMPLETED = 'item/completed';

    private const string TURN_COMPLETED = 'turn/completed';

    private const string TOKEN_USAGE_UPDATED = 'thread/tokenUsage/updated';

    private const array THREAD_TOKENS = [
        'params',
        'tokenUsage',
        'total',
        'totalTokens',
    ];

    private const array LAST_TOKENS = [
        'params',
        'tokenUsage',
        'last',
        'totalTokens',
    ];

    private const array THREAD_ID = [
        'result',
        'thread',
        'id',
    ];

    private const array ITEM_TYPE = [
        'params',
        'item',
        'type',
    ];

    private const array ITEM_TEXT = [
        'params',
        'item',
        'text',
    ];

    private const array TURN_STATUS = [
        'params',
        'turn',
        'status',
    ];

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
        return $this->line->text(self::ID) === $id;
    }

    /**
     * The id of the thread an answer names.
     */
    public function threadId(): string
    {
        return $this->line->text(...self::THREAD_ID);
    }

    /**
     * Whether the message says an agent message finished.
     */
    public function isAgentMessage(): bool
    {
        $isItem = $this->line->text(self::METHOD) === self::ITEM_COMPLETED;

        return $isItem && $this->line->text(...self::ITEM_TYPE) === __('core.drivers.codex.app_server_message.agent_message');
    }

    /**
     * The text of a finished agent message.
     */
    public function agentText(): string
    {
        return $this->line->text(...self::ITEM_TEXT);
    }

    /**
     * Whether the message reports the thread's token usage.
     */
    public function isTokenUsage(): bool
    {
        return $this->line->text(self::METHOD) === self::TOKEN_USAGE_UPDATED;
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
        return $this->line->text(self::METHOD) === self::TURN_COMPLETED;
    }

    /**
     * Whether the finished turn hasSucceeded.
     */
    public function isTurnSuccessful(): bool
    {
        return $this->line->text(...self::TURN_STATUS) === self::COMPLETED_STATUS;
    }
}
