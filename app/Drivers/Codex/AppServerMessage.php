<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * One JSON-RPC message the Codex app server wrote, read through its own methods.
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
    private const array THREAD_TOKENS = ['params', 'tokenUsage', 'total', 'totalTokens'];

    /**
     * The last tokens.
     */
    private const array LAST_TOKENS = ['params', 'tokenUsage', 'last', 'totalTokens'];

    /**
     * The size of the model's window in tokens.
     */
    private const array CONTEXT_WINDOW = ['params', 'tokenUsage', 'modelContextWindow'];

    /**
     * The thread id.
     */
    private const array THREAD_ID = ['result', 'thread', 'id'];

    /**
     * The thread an event is about.
     */
    private const array EVENT_THREAD_ID = ['params', 'threadId'];

    /**
     * The item type.
     */
    private const array ITEM_TYPE = ['params', 'item', 'type'];

    /**
     * The item text.
     */
    private const array ITEM_TEXT = ['params', 'item', 'text'];

    /**
     * The turn status.
     */
    private const array TURN_STATUS = ['params', 'turn', 'status'];

    /**
     * The completed status.
     */
    private const string COMPLETED_STATUS = 'completed';

    /**
     * The type of an item that holds words of the agent.
     */
    private const string AGENT_ITEM_TYPE = 'agentMessage';

    /**
     * The type of the item in which Codex reasons.
     */
    private const string REASONING_ITEM_TYPE = 'reasoning';

    /**
     * The method of the next words of the summary of Codex's reasoning.
     */
    private const string REASONING_WORDS_ADDED = 'item/reasoning/summaryTextDelta';

    /**
     * The method that opens the next part of the summary.
     */
    private const string REASONING_PART_ADDED = 'item/reasoning/summaryPartAdded';

    /**
     * What stands between two parts of the summary.
     */
    private const string PART_BREAK = "\n\n";

    /**
     * The parts of the summary of a finished reasoning.
     */
    private const array ITEM_SUMMARY = ['params', 'item', 'summary'];

    /**
     * The method of the next words of Codex's whole reasoning, for models that give it.
     */
    private const string REASONING_TEXT_ADDED = 'item/reasoning/textDelta';

    /**
     * The id of the turn an answer started.
     */
    private const array STARTED_TURN_ID = ['result', 'turn', 'id'];

    /**
     * Why a request was refused.
     */
    private const array ERROR_MESSAGE = ['error', 'message'];

    /**
     * The driver started an item of its turn.
     */
    private const string ITEM_STARTED = 'item/started';

    /**
     * The driver wrote the next words of an agent message.
     */
    private const string WORDS_ADDED = 'item/agentMessage/delta';

    /**
     * The next words of an agent message.
     */
    private const array WORDS = ['params', 'delta'];

    /**
     * The limits of the account's subscription changed.
     */
    private const string LIMITS_UPDATED = 'account/rateLimits/updated';

    /**
     * How much of each limit of the subscription is used.
     */
    private const array LIMITS = ['params', 'rateLimits'];

    /**
     * The names of the limits: the one that ends first, and the other.
     */
    private const array LIMIT_NAMES = ['primary', 'secondary'];

    /**
     * The name of the subscription the limits belong to.
     */
    private const array SUBSCRIPTION = [...self::LIMITS, 'planType'];

    public function __construct(private JsonLine $line) {}

    /**
     * Makes a message from one line.
     */
    public static function of(JsonLine $line): self
    {
        return new self($line);
    }

    /**
     * The message the run reads when the driver has ended.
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
     * What the answer to a request for a turn says of its prompt.
     */
    public function promptOutcome(): PromptOutcome
    {
        return match (true) {
            $this->line->text(...self::STARTED_TURN_ID)->isDefined() => PromptOutcome::Taken,
            $this->line->text(...self::ERROR_MESSAGE)->isDefined() => PromptOutcome::Refused,
            default => PromptOutcome::Unknown,
        };
    }

    /**
     * Whether the message says an agent message finished.
     */
    public function isAgentMessage(): bool
    {
        return $this->line->isTextAt(self::ITEM_COMPLETED, self::METHOD)
            && $this->line->isTextAt(self::AGENT_ITEM_TYPE, ...self::ITEM_TYPE);
    }

    /**
     * The type of the text the agent starts writing, what it says it is doing included; none when the message starts no
     * text.
     *
     * @return Option<DriverTextType>
     */
    public function startedText(): Option
    {
        $isStart = $this->line->isTextAt(self::ITEM_STARTED, self::METHOD);

        return match (true) {
            $isStart && $this->line->isTextAt(self::AGENT_ITEM_TYPE, ...self::ITEM_TYPE) => Option::fromValue(
                DriverTextType::Reply,
            ),
            $isStart && $this->line->isTextAt(self::REASONING_ITEM_TYPE, ...self::ITEM_TYPE) => Option::fromValue(
                DriverTextType::Thinking,
            ),
            default => None::create(),
        };
    }

    /**
     * The next words of the text the agent is writing; none when the message adds no words.
     *
     * @return Option<string>
     */
    public function addedWords(): Option
    {
        if ($this->line->isTextAt(self::REASONING_PART_ADDED, self::METHOD)) {
            return new Some(self::PART_BREAK);
        }

        return $this->line->words(...self::WORDS)
            ->filter(fn (): bool => $this->line->isTextAt(self::WORDS_ADDED, self::METHOD)
                || $this->line->isTextAt(self::REASONING_WORDS_ADDED, self::METHOD)
                || $this->line->isTextAt(self::REASONING_TEXT_ADDED, self::METHOD));
    }

    /**
     * The whole summary of a reasoning that finished, empty when Codex sent none; none for any other message.
     *
     * @return Option<string>
     */
    public function finishedThought(): Option
    {
        $isFinished = $this->line->isTextAt(self::ITEM_COMPLETED, self::METHOD)
            && $this->line->isTextAt(self::REASONING_ITEM_TYPE, ...self::ITEM_TYPE);

        return Option::when($isFinished, fn (): string => implode(
            self::PART_BREAK,
            $this->line->texts(...self::ITEM_SUMMARY),
        ));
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
     * Whether the message reports the limits of the account's subscription.
     */
    public function isUsageLimits(): bool
    {
        return $this->line->isTextAt(self::LIMITS_UPDATED, self::METHOD);
    }

    /**
     * How full the context is after the thread's last model request, in percent of the model's window; none when the
     * message names no window.
     *
     * @return Option<int>
     */
    public function contextPercent(): Option
    {
        return $this->contextWindow()->map(fn (int $window): int => (int) round($this->lastTokens() / $window * 100));
    }

    /**
     * How many tokens the context of the thread's model holds; none when the message names no window.
     *
     * @return Option<int>
     */
    public function contextWindow(): Option
    {
        return Option::fromValue($this->line->number(...self::CONTEXT_WINDOW), 0);
    }

    /**
     * The name of the subscription the message reports; none for an API key.
     *
     * @return Option<string>
     */
    public function subscription(): Option
    {
        return $this->line->text(...self::SUBSCRIPTION);
    }

    /**
     * The limits of the subscription the message reports.
     *
     * @return list<UsageLimitData>
     */
    public function usageLimits(): array
    {
        $limits = [];

        foreach (self::LIMIT_NAMES as $name) {
            foreach ($this->usageLimitNamed($name) as $limit) {
                $limits[] = $limit;
            }
        }

        return $limits;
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

    /**
     * The limit of this name in the message; none when the message does not report it.
     *
     * @param  string  $name
     * @return Option<UsageLimitData>
     */
    private function usageLimitNamed(string $name): Option
    {
        $path = [...self::LIMITS, $name];
        $minutes = $this->line->number(...$path, ...['windowDurationMins']);
        $usedPercent = $this->line->decimal(...$path, ...['usedPercent']);
        $resetsAt = $this->line->number(...$path, ...['resetsAt']);

        return Option::when(
            $minutes > 0,
            static fn (): UsageLimitData => UsageLimitData::ofReport($minutes, $usedPercent, $resetsAt),
        );
    }

    /**
     * Whether the message is about another thread, such as that of a subagent the agent started.
     */
    public function isOfOtherThread(string $threadId): bool
    {
        return $this->line->text(...self::EVENT_THREAD_ID)->reject($threadId)->isDefined();
    }
}
