<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * One event Claude wrote in stream-json mode, read through its own methods.
 */
final readonly class StreamJsonEvent
{
    /**
     * The type.
     */
    private const string TYPE = 'type';

    /**
     * The text block.
     */
    private const string TEXT_BLOCK = 'text';

    /**
     * The text.
     */
    private const string TEXT = 'text';

    /**
     * The message.
     */
    private const string MESSAGE = 'message';

    /**
     * The content.
     */
    private const string CONTENT = 'content';

    /**
     * The is error.
     */
    private const string IS_ERROR = 'is_error';

    /**
     * The result.
     */
    private const string RESULT = 'result';

    /**
     * The origin.
     */
    private const string ORIGIN = 'origin';

    /**
     * The usage.
     */
    private const string USAGE = 'usage';

    /**
     * The token counts of a result's usage that add up to the tokens its turn used.
     */
    private const array USED_TOKENS = [
        'input_tokens',
        'cache_creation_input_tokens',
        'cache_read_input_tokens',
        'output_tokens',
    ];

    /**
     * The model that wrote a message.
     */
    private const string MODEL = 'model';

    /**
     * What each model used in the turn, with the size of its window.
     */
    private const string MODEL_USAGE = 'modelUsage';

    /**
     * The size of a model's window in tokens.
     */
    private const string CONTEXT_WINDOW = 'contextWindow';

    /**
     * The origin type.
     */
    private const string ORIGIN_TYPE = 'kind';

    /**
     * What happened in the stream of an answer.
     */
    private const string STREAMED = 'event';

    /**
     * The id of the tool call a subagent works for; the agent's own words have none.
     */
    private const string SUBAGENT = 'parent_tool_use_id';

    /**
     * The type of a block that holds what the agent thinks.
     */
    private const string THINKING_BLOCK = 'thinking';

    /**
     * What the agent writes in each block that holds text.
     */
    private const array TEXT_TYPES = [
        self::THINKING_BLOCK => DriverTextType::Thinking,
        self::TEXT_BLOCK => DriverTextType::Reply,
    ];

    /**
     * The name of the subscription of the signed-in account, in the answer to the start of a session.
     */
    private const array SUBSCRIPTION = ['response', 'response', 'account', 'subscriptionType'];

    /**
     * The name the driver gives in place of a subscription when the login does not say which one it is on.
     */
    private const string UNKNOWN_SUBSCRIPTION = 'API';

    /**
     * How much of each limit of the subscription is used, by the name of its window.
     */
    private const array LIMITS = ['rate_limit_info', 'unifiedWindows'];

    /**
     * The length of each window of a subscription in minutes, by its name.
     */
    private const array WINDOW_MINUTES = [
        'five_hour' => 300,
        'seven_day' => 10080,
    ];

    public function __construct(private JsonLine $line) {}

    /**
     * Makes an event from one line.
     */
    public static function of(JsonLine $line): self
    {
        return new self($line);
    }

    /**
     * Whether the event is of this type.
     */
    public function is(StreamJsonEventType $type): bool
    {
        return $this->line->isTextAt($type->value, self::TYPE);
    }

    /**
     * Whether the event is the assistant speaking.
     */
    public function isAssistant(): bool
    {
        return $this->is(StreamJsonEventType::Assistant);
    }

    /**
     * Whether the event is the result of the turn the journal requested. A turn Claude starts by itself, to note that a
     * command in the background ended, names its origin.
     */
    public function isResult(): bool
    {
        $hasOrigin = $this->line->text(self::ORIGIN, self::ORIGIN_TYPE)->isDefined();

        return $this->is(StreamJsonEventType::Result) && ! $hasOrigin;
    }

    /**
     * Whether the event ends the wait for one of this type.
     */
    public function ends(StreamJsonEventType $type): bool
    {
        if ($type->is(StreamJsonEventType::Result)) {
            return $this->isResult();
        }

        return $this->is($type);
    }

    /**
     * Whether the event is a step in what the agent itself is writing.
     */
    public function isWriting(): bool
    {
        return $this->is(StreamJsonEventType::Stream) && $this->line->text(self::SUBAGENT)->isEmpty();
    }

    /**
     * The type of the text the agent starts writing; none when the event starts no text.
     *
     * @return Option<DriverTextType>
     */
    public function startedText(): Option
    {
        return $this->line->text(self::STREAMED, 'content_block', self::TYPE)
            ->flatMap(Option::fromArraysValue(self::TEXT_TYPES, ?));
    }

    /**
     * The next words of the text the agent is writing; none when the event adds no words.
     *
     * @return Option<string>
     */
    public function addedWords(): Option
    {
        return $this->line->words(self::STREAMED, 'delta', self::TEXT)
            ->orElse($this->line->words(self::STREAMED, 'delta', self::THINKING_BLOCK));
    }

    /**
     * Whether the text the agent was writing is complete.
     */
    public function finishesText(): bool
    {
        return $this->line->isTextAt('content_block_stop', self::STREAMED, self::TYPE);
    }

    /**
     * The text blocks of an assistant event, in order.
     *
     * @return list<string>
     */
    public function assistantTexts(): array
    {
        $texts = [];

        foreach ($this->line->entries(self::MESSAGE, self::CONTENT) as $block) {
            if ($block->isTextAt(self::TEXT_BLOCK, self::TYPE)) {
                array_push($texts, ...$block->text(self::TEXT));
            }
        }

        return $texts;
    }

    /**
     * The name of the subscription of the signed-in account; none when the event does not say it.
     *
     * @return Option<string>
     */
    public function subscription(): Option
    {
        return $this->line->text(...self::SUBSCRIPTION)
            ->map(self::nameWithoutDriver(...))
            ->reject(self::UNKNOWN_SUBSCRIPTION);
    }

    /**
     * The limits of the subscription the event reports; none for any other event.
     *
     * @return list<UsageLimitData>
     */
    public function usageLimits(): array
    {
        $limits = [];

        foreach (self::WINDOW_MINUTES as $window => $minutes) {
            $path = [...self::LIMITS, $window];
            $resetsAt = $this->line->number(...$path, ...['resetsAt']);
            $utilization = $this->line->decimal(...$path, ...['utilization']);

            if ($resetsAt > 0) {
                $limits[] = UsageLimitData::ofReport($minutes, $utilization * 100, $resetsAt);
            }
        }

        return $limits;
    }

    /**
     * Whether the event is the agent itself speaking, not a subagent of it.
     */
    public function isAgentSpeaking(): bool
    {
        return $this->isAssistant() && $this->line->text(self::SUBAGENT)->isEmpty();
    }

    /**
     * How full the context is after this message of the agent, in percent of the window the turn's result names for its
     * model; none for a result that names no window.
     *
     * @param  self  $result
     * @return Option<int>
     */
    public function contextPercentIn(self $result): Option
    {
        return $this->contextWindowIn($result)->map(
            fn (int $window): int => (int) round($this->messageTokens() / $window * 100),
        );
    }

    /**
     * How many tokens the context of the model that wrote this message holds, as the turn's result names it; none for a
     * result that names no window.
     *
     * @param  self  $result
     * @return Option<int>
     */
    public function contextWindowIn(self $result): Option
    {
        $model = $this->line->text(self::MESSAGE, self::MODEL)->getOrElse(self::MODEL);

        return Option::fromValue($result->line->number(self::MODEL_USAGE, $model, self::CONTEXT_WINDOW), 0);
    }

    /**
     * The tokens the context holds after this message: what was sent to the model and what it wrote.
     */
    private function messageTokens(): int
    {
        $counts = array_map($this->line->number(self::MESSAGE, self::USAGE, ?), self::USED_TOKENS);

        return array_sum($counts);
    }

    /**
     * Whether the turn's result is an error.
     */
    public function isError(): bool
    {
        return $this->line->isTrue(self::IS_ERROR);
    }

    /**
     * The tokens the result's turn used: its input, read and written cache, and output.
     */
    public function usedTokens(): int
    {
        $counts = array_map($this->usageCount(...), self::USED_TOKENS);

        return array_sum($counts);
    }

    /**
     * The same tokens, for a driver that prints only its result; none when one of the counts is not there.
     *
     * @return Option<int>
     */
    public function measuredTokens(): Option
    {
        return $this->line->sumAt(self::USED_TOKENS, self::USAGE);
    }

    /**
     * Whether the result says the turn came to a good end.
     */
    public function isSuccess(): bool
    {
        return $this->isResult() && ! $this->isError() && $this->line->isTextAt('success', 'subtype');
    }

    /**
     * One count of the result's usage.
     */
    private function usageCount(string $name): int
    {
        return $this->line->number(self::USAGE, $name);
    }

    /**
     * The text of the turn's result; none for a result without one.
     *
     * @return Option<string>
     */
    public function resultText(): Option
    {
        return $this->line->text(self::RESULT);
    }

    /**
     * The name of a subscription without the name of the driver before it, such as Max for Claude Max.
     */
    private static function nameWithoutDriver(string $subscription): string
    {
        return Str::afterLast($subscription, ' ');
    }
}
