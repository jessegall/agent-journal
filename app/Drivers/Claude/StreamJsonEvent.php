<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * One event Claude wrote in stream-json mode, read through its own methods.
 */
final readonly class StreamJsonEvent
{
    private const string TYPE = 'type';

    private const string TEXT_BLOCK = 'text';

    private const string TEXT = 'text';

    private const string MESSAGE = 'message';

    private const string CONTENT = 'content';

    private const string IS_ERROR = 'is_error';

    /**
     * The key of what went wrong in a result, one text each.
     */
    private const string ERRORS = 'errors';

    private const string RESULT = 'result';

    private const string API_ERROR_STATUS = 'api_error_status';

    private const int UNAUTHORIZED_STATUS = 401;

    /**
     * How the result of a turn starts when the sign-in is refused.
     */
    private const string REFUSED = 'Failed to authenticate';

    private const string ORIGIN = 'origin';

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
     * What the name of a message starts with when the driver wrote it itself, such as <synthetic>.
     */
    private const string NO_MODEL = '<';

    /**
     * What each model used in the turn, with the size of its window.
     */
    private const string MODEL_USAGE = 'modelUsage';

    /**
     * The size of a model's window in tokens.
     */
    private const string CONTEXT_WINDOW = 'contextWindow';

    private const string ORIGIN_TYPE = 'kind';

    /**
     * What happened in the stream of an answer.
     */
    private const string STREAMED = 'event';

    /**
     * The id of the tool call a native agent works for; the agent's own words have none.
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

    /**
     * The subtype of an event that says a request failed and is tried again.
     */
    private const string RETRY = 'api_retry';

    /**
     * What went wrong with a request.
     */
    private const string REQUEST_ERROR = 'error';

    /**
     * The words of Claude Code for what goes wrong at the provider and passes by itself.
     */
    private const array TROUBLES = [
        'overloaded' => ProviderTrouble::Overloaded,
        'server_error' => ProviderTrouble::Unreachable,
        'unknown' => ProviderTrouble::Unreachable,
    ];

    /**
     * The word for too many requests, which on a request that is not tried again means that the usage is up.
     */
    private const string RATE_LIMIT = 'rate_limit';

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
     * Whether the event opens a session.
     */
    private function isStartOfSession(): bool
    {
        return $this->is(StreamJsonEventType::System) && $this->line->isTextAt('init', 'subtype');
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
     * Why the provider refused a request that Claude Code tries again; none for any other event.
     *
     * @return Option<ProviderTrouble>
     */
    public function refusal(): Option
    {
        if (! $this->isRetry()) {
            return new None();
        }

        if ($this->line->isTextAt(self::RATE_LIMIT, self::REQUEST_ERROR)) {
            return new Some(ProviderTrouble::TooManyRequests);
        }

        return $this->trouble();
    }

    /**
     * Whether the event says that Claude Code sends a request again.
     */
    private function isRetry(): bool
    {
        return $this->is(StreamJsonEventType::System) && $this->line->isTextAt(self::RETRY, 'subtype');
    }

    /**
     * What of the provider made Claude Code give up, in the message it writes in the place of an answer; none for a message
     * of the agent.
     *
     * @return Option<ProviderTrouble>
     */
    public function lastRefusal(): Option
    {
        return Option::when($this->isAssistant(), $this->trouble(...))->flatMap(
            static fn (Option $trouble): Option => $trouble,
        );
    }

    /**
     * Whether the agent answers: it thinks, writes or uses a tool.
     */
    public function isAnswer(): bool
    {
        return $this->is(StreamJsonEventType::Stream) || $this->isMessage();
    }

    /**
     * Whether the event holds what is not to be done twice: words of the agent or a tool.
     */
    public function isWork(): bool
    {
        if ($this->startedText()->select(DriverTextType::Reply)->isDefined()) {
            return true;
        }

        return $this->isMessage() && array_any(
            $this->line->entries(self::MESSAGE, self::CONTENT),
            static fn (JsonLine $block): bool => ! $block->isTextAt(self::THINKING_BLOCK, self::TYPE),
        );
    }

    /**
     * Whether the event gives the agent what a tool answered, after which the provider is to answer again.
     */
    public function isToolEnd(): bool
    {
        return $this->is(StreamJsonEventType::User) && array_any(
            $this->line->entries(self::MESSAGE, self::CONTENT),
            static fn (JsonLine $block): bool => $block->isTextAt('tool_result', self::TYPE),
        );
    }

    /**
     * Whether the event is a message of the agent itself, and not why it has none.
     */
    private function isMessage(): bool
    {
        return $this->isAssistant() && $this->line->text(self::REQUEST_ERROR)->isEmpty();
    }

    /**
     * What is wrong with the provider by the word of the event.
     *
     * @return Option<ProviderTrouble>
     */
    private function trouble(): Option
    {
        return $this->line->text(self::REQUEST_ERROR)->flatMap(Option::fromArraysValue(self::TROUBLES, ?));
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
     * Whether the event is the agent itself speaking, not a native agent of it.
     */
    public function isAgentSpeaking(): bool
    {
        return $this->isAssistant() && $this->line->text(self::SUBAGENT)->isEmpty();
    }

    /**
     * The model the event says the agent works on: the one the start of a session names, or the one that wrote a message
     * of the agent itself; none for any other event, and for a message no model wrote.
     *
     * @return Option<string>
     */
    public function runningModel(): Option
    {
        $name = match (true) {
            $this->isStartOfSession() => $this->line->text(self::MODEL),
            $this->isAgentSpeaking() => $this->line->text(self::MESSAGE, self::MODEL),
            default => new None(),
        };

        return $name->filter(static fn (string $written): bool => ! str_starts_with($written, self::NO_MODEL));
    }

    /**
     * What the context holds after this message of the agent, within the window the turn's result names for its model;
     * none when the window or a token count is missing.
     *
     * @param  self  $result
     * @return Option<ContextUsage>
     */
    public function contextUsageIn(self $result): Option
    {
        $model = $this->line->text(self::MESSAGE, self::MODEL)->getOrElse(self::MODEL);
        $window = $result->line->number(self::MODEL_USAGE, $model, self::CONTEXT_WINDOW);

        if ($window <= 0) {
            return new None();
        }

        return $this->line->sumAt(self::USED_TOKENS, self::MESSAGE, self::USAGE)->map(
            static fn (int $tokens): ContextUsage => new ContextUsage($tokens, $window),
        );
    }

    /**
     * Whether the turn's result is an error.
     */
    public function isError(): bool
    {
        return $this->line->isTrue(self::IS_ERROR);
    }

    /**
     * Whether the turn's result says that Anthropic refused the sign-in.
     */
    public function isSignInRefused(): bool
    {
        if (! $this->isError()) {
            return false;
        }

        return $this->line->number(self::API_ERROR_STATUS) === self::UNAUTHORIZED_STATUS
            || $this->resultText()->filter(Str::startsWith(?, self::REFUSED))
                ->isDefined();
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
     * The text of the turn's result, or the first error of one that failed without a text; none for a result without either.
     *
     * @return Option<string>
     */
    public function resultText(): Option
    {
        return $this->line->text(self::RESULT)->orElse($this->line->text(self::ERRORS, '0'));
    }

    /**
     * The name of a subscription without the name of the driver before it, such as Max for Claude Max.
     */
    private static function nameWithoutDriver(string $subscription): string
    {
        return Str::afterLast($subscription, ' ');
    }
}
