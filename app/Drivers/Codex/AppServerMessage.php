<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * One JSON-RPC message the Codex app server wrote, read through its own methods.
 */
final readonly class AppServerMessage
{
    private const string ID = 'id';

    private const string METHOD = 'method';

    private const string ITEM_COMPLETED = 'item/completed';

    private const string TURN_COMPLETED = 'turn/completed';

    private const string TOKEN_USAGE_UPDATED = 'thread/tokenUsage/updated';

    private const array THREAD_TOKENS = ['params', 'tokenUsage', 'total', 'totalTokens'];

    private const array LAST_TOKENS = ['params', 'tokenUsage', 'last', 'totalTokens'];

    /**
     * The size of the model's window in tokens.
     */
    private const array CONTEXT_WINDOW = ['params', 'tokenUsage', 'modelContextWindow'];

    private const array THREAD_ID = ['result', 'thread', 'id'];

    /**
     * The model the answer to the start or resume of a thread names.
     */
    private const array OPENED_MODEL = ['result', 'model'];

    private const string MODEL_REROUTED = 'model/rerouted';

    private const array REROUTED_MODEL = ['params', 'toModel'];

    /**
     * The thread an event is about.
     */
    private const array EVENT_THREAD_ID = ['params', 'threadId'];

    private const array ITEM_TYPE = ['params', 'item', 'type'];

    private const array ITEM_TEXT = ['params', 'item', 'text'];

    private const array ITEM_ID = ['params', 'item', 'id'];

    private const array ITEM_STATUS = ['params', 'item', 'status'];

    private const array ITEM_SERVER = ['params', 'item', 'server'];

    private const array ITEM_TOOL = ['params', 'item', 'tool'];

    private const array ITEM_ERROR = ['params', 'item', 'error', 'message'];

    private const array ITEM_ANSWER = ['params', 'item', 'result', 'content'];

    /**
     * The type of an item for a tool of an MCP server.
     */
    private const string SERVER_TOOL_ITEM_TYPE = 'mcpToolCall';

    private const string FAILED_STATUS = 'failed';

    private const array TURN_STATUS = ['params', 'turn', 'status'];

    /**
     * Why a turn failed.
     */
    private const array TURN_ERROR = ['params', 'turn', 'error', 'message'];

    private const string COMPLETED_STATUS = 'completed';

    private const string UNAUTHORIZED = 'unauthorized';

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
     * The name of the one model the limits count, absent or null for the limits of the whole account.
     */
    private const array LIMITS_MODEL = [...self::LIMITS, 'limitName'];

    /**
     * The name of the subscription the limits belong to.
     */
    private const array SUBSCRIPTION = [...self::LIMITS, 'planType'];

    /**
     * A request to the provider failed.
     */
    private const string REQUEST_FAILED = 'error';

    /**
     * Whether the driver tries the failed request again.
     */
    private const array WILL_RETRY = ['params', 'willRetry'];

    /**
     * What went wrong with a request, as a word or as an object under that word.
     */
    private const array REQUEST_ERROR = ['params', 'error', 'codexErrorInfo'];

    /**
     * What made the turn fail, as a word or as an object under that word.
     */
    private const array FAILED_TURN_ERROR = ['params', 'turn', 'error', 'codexErrorInfo'];

    /**
     * The status the provider answered with, within what went wrong.
     */
    private const string HTTP_STATUS = 'httpStatusCode';

    private const string OVERLOADED = 'serverOverloaded';

    /**
     * The words for a connection to the provider that failed or was lost.
     */
    private const array CONNECTION_ERRORS = [
        'httpConnectionFailed',
        'responseStreamConnectionFailed',
        'responseStreamDisconnected',
        'responseTooManyFailedAttempts',
        'internalServerError',
    ];

    private const int TOO_MANY_REQUESTS = 429;

    /**
     * The statuses with which a provider says that it has no room now.
     */
    private const array OVERLOADED_STATUSES = [503, 529];

    /**
     * The types of an item that say nothing of work: what the agent was asked, and what it thinks.
     */
    private const array ITEMS_WITHOUT_WORK = ['userMessage', self::REASONING_ITEM_TYPE];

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
     * The model the message says the thread works on: the one a thread opened with, or the one a request was sent on to;
     * none for any other message.
     *
     * @return Option<string>
     */
    public function runningModel(): Option
    {
        if ($this->line->isTextAt(self::MODEL_REROUTED, self::METHOD)) {
            return $this->line->text(...self::REROUTED_MODEL);
        }

        return $this->line->text(...self::OPENED_MODEL);
    }

    /**
     * Whether the turn failed because Codex refused the sign-in.
     */
    public function isSignInRefused(): bool
    {
        return $this->line->isTextAt(self::UNAUTHORIZED, ...self::FAILED_TURN_ERROR)
            || $this->turnError()->filter(CodexSignIn::isRefusalIn(...))->isDefined();
    }

    /**
     * The words with which Codex refused a request for its sign-in; none for any other answer.
     *
     * @return Option<string>
     */
    public function refusedSignInRequest(): Option
    {
        return $this->line->text(...self::ERROR_MESSAGE)->filter(CodexSignIn::isRefusalIn(...));
    }

    /**
     * Why the request was refused, in the words of the driver.
     *
     * @return Option<string>
     */
    public function requestError(): Option
    {
        return $this->line->text(...self::ERROR_MESSAGE);
    }

    /**
     * Why the turn failed, in the words of the driver.
     *
     * @return Option<string>
     */
    public function turnError(): Option
    {
        return $this->line->text(...self::TURN_ERROR);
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
                || $this->line->isTextAt(__('core.drivers.codex.app_server_message.reasoning_text_added'), self::METHOD));
    }

    /**
     * The whole summary of a reasoning that finished, empty when Codex sent none; none for any other message.
     *
     * @return Option<string>
     */
    public function finishedThought(): Option
    {
        return Option::when($this->isFinished(), fn (): string => implode(
            self::PART_BREAK,
            $this->line->texts(...self::ITEM_SUMMARY),
        ));
    }

    /**
     * Whether the line completes a piece of reasoning.
     */
    private function isFinished(): bool
    {
        return $this->line->isTextAt(self::ITEM_COMPLETED, self::METHOD)
            && $this->line->isTextAt(self::REASONING_ITEM_TYPE, ...self::ITEM_TYPE);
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
     * The tool of a server the message says failed, with why; none for any other message.
     *
     * @return Option<ToolFailure>
     */
    public function toolFailure(): Option
    {
        if (! $this->isServerToolFailure()) {
            return new None();
        }

        $toolName = implode('__', [
            'mcp',
            ...$this->line->text(...self::ITEM_SERVER),
            ...$this->line->text(...self::ITEM_TOOL),
        ]);

        $output = $this->failureReason();

        return $this->line->text(...self::ITEM_ID)->map(static fn (string $callId): ToolFailure => new ToolFailure(
            $toolName,
            $callId,
            $output,
        ));
    }

    /**
     * Whether the message is the end of a tool of a server that failed.
     */
    private function isServerToolFailure(): bool
    {
        return $this->line->isTextAt(self::ITEM_COMPLETED, self::METHOD)
            && $this->line->isTextAt(self::SERVER_TOOL_ITEM_TYPE, ...self::ITEM_TYPE)
            && $this->line->isTextAt(self::FAILED_STATUS, ...self::ITEM_STATUS);
    }

    /**
     * Why the tool of the message failed: what its server refused the call with, or else the text of its answer.
     */
    private function failureReason(): string
    {
        $texts = [];

        foreach ($this->line->entries(...self::ITEM_ANSWER) as $part) {
            array_push($texts, ...$part->text('text'));
        }

        return $this->line->text(...self::ITEM_ERROR)->getOrElse(implode("\n", $texts));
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
     * What the context holds after the thread's last model request, within the window of its model; none when the message
     * omits the window or token count.
     *
     * @return Option<ContextUsage>
     */
    public function contextUsage(): Option
    {
        $window = $this->line->number(...self::CONTEXT_WINDOW);

        if ($window <= 0) {
            return new None();
        }

        return $this->line->countAt(...self::LAST_TOKENS)->map(
            static fn (int $tokens): ContextUsage => new ContextUsage($tokens, $window),
        );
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
     * Why the provider refused a request that the driver tries again; none for any other message.
     *
     * @return Option<ProviderTrouble>
     */
    public function refusal(): Option
    {
        // Codex only tries again what passes by itself, also when it does not say what that is.
        return Option::when($this->isRefusal(), fn (): ProviderTrouble => $this->troubleAt(self::REQUEST_ERROR)
            ->getOrElse(ProviderTrouble::Unreachable));
    }

    /**
     * Whether the provider refused a request that the driver tries again.
     */
    private function isRefusal(): bool
    {
        return $this->line->isTextAt(self::REQUEST_FAILED, self::METHOD) && $this->line->isTrue(...self::WILL_RETRY);
    }

    /**
     * What of the provider made the turn fail; none for a turn that failed on something else or did not fail.
     *
     * @return Option<ProviderTrouble>
     */
    public function turnTrouble(): Option
    {
        if ($this->isTurnSuccessful()) {
            return new None();
        }

        return $this->troubleAt(self::FAILED_TURN_ERROR);
    }

    /**
     * Whether the message shows that the provider answers: the agent thinks, writes or uses a tool.
     */
    public function isAnswer(): bool
    {
        return $this->isWork() || $this->startedText()->isDefined() || $this->addedWords()->isDefined();
    }

    /**
     * Whether the message starts something that is not to be done twice: words of the agent or a tool.
     */
    public function isWork(): bool
    {
        return $this->line->isTextAt(self::ITEM_STARTED, self::METHOD)
            && $this->line->text(...self::ITEM_TYPE)
                ->filterNot(in_array(?, self::ITEMS_WITHOUT_WORK, true))
                ->isDefined();
    }

    /**
     * Whether the message ends a tool, after which the provider is to answer again.
     */
    public function isToolEnd(): bool
    {
        return $this->line->isTextAt(self::ITEM_COMPLETED, self::METHOD)
            && $this->line->text(...self::ITEM_TYPE)
                ->filterNot(static fn (string $type): bool => in_array(
                    $type,
                    [...self::ITEMS_WITHOUT_WORK, self::AGENT_ITEM_TYPE],
                    true,
                ))
                ->isDefined();
    }

    /**
     * What of the provider went wrong, at the path; none for what has another cause.
     *
     * @param  list<string>  $path
     * @return Option<ProviderTrouble>
     */
    private function troubleAt(array $path): Option
    {
        if ($this->line->isTextAt(self::OVERLOADED, ...$path)) {
            return new Some(ProviderTrouble::Overloaded);
        }

        $named = [...$this->line->text(...$path), ...$this->line->keys(...$path)];
        $connectionErrors = array_values(array_intersect($named, self::CONNECTION_ERRORS));

        if ($connectionErrors === []) {
            return new None();
        }

        $status = $this->line->number(...$path, ...[$connectionErrors[0], self::HTTP_STATUS]);

        return new Some(match (true) {
            $status === self::TOO_MANY_REQUESTS => ProviderTrouble::TooManyRequests,
            in_array($status, self::OVERLOADED_STATUSES, true) => ProviderTrouble::Overloaded,
            default => ProviderTrouble::Unreachable,
        });
    }

    /**
     * Whether the finished turn succeeded.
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

        $model = $this->line->text(...self::LIMITS_MODEL);

        return Option::when(
            $minutes > 0,
            static fn (): UsageLimitData => UsageLimitData::ofReport($minutes, $usedPercent, $resetsAt, $model),
        );
    }

    /**
     * Whether the message is about another thread, such as that of a native agent the agent started.
     */
    public function isOfOtherThread(string $threadId): bool
    {
        return $this->line->text(...self::EVENT_THREAD_ID)->reject($threadId)->isDefined();
    }
}
