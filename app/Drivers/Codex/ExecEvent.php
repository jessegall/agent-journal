<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * One event `codex exec` printed as a JSON line, read through its own methods.
 */
final readonly class ExecEvent
{
    private const string TYPE = 'type';

    private const string THREAD_STARTED = 'thread.started';

    private const string THREAD_ID = 'thread_id';

    private const string ITEM_COMPLETED = 'item.completed';

    private const string ITEM = 'item';

    private const string AGENT_MESSAGE = 'agent_message';

    private const string TEXT = 'text';

    private const string TURN_COMPLETED = 'turn.completed';

    private const string TURN_FAILED = 'turn.failed';

    private const string ERROR = 'error';

    private const string MESSAGE = 'message';

    private const string USAGE = 'usage';

    private const string INPUT_TOKENS = 'input_tokens';

    private const string OUTPUT_TOKENS = 'output_tokens';

    private const string ITEM_STARTED = 'item.started';

    /**
     * The items in which the agent does nothing yet: its thoughts, and what Codex warns of.
     */
    private const array NO_WORK = ['reasoning', self::ERROR];

    /**
     * What Codex says of a provider without room: `codex exec` gives its words alone, and no code.
     */
    private const array BUSY_WORDS = [
        'overloaded',
        'at capacity',
        'high demand',
        'Too Many Requests',
        'Service Unavailable',
    ];

    /**
     * What Codex says of a connection it makes again.
     */
    private const array LOST_WORDS = ['reconnecting', 'stream disconnected', 'error sending request'];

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
     * Why the provider refused a request that Codex tries again; none for any other event.
     *
     * @return Option<ProviderTrouble>
     */
    public function refusal(): Option
    {
        if (! $this->line->isTextAt(self::ERROR, self::TYPE)) {
            return new None();
        }

        return $this->line->text(self::MESSAGE)->flatMap(self::troubleIn(...));
    }

    /**
     * What of the provider made the turn fail; none for a turn that failed on something else or did not fail.
     *
     * @return Option<ProviderTrouble>
     */
    public function turnTrouble(): Option
    {
        if (! $this->isTurnFailed()) {
            return new None();
        }

        return $this->failureMessage()->flatMap(self::troubleIn(...));
    }

    /**
     * Whether the event holds what is not to be done twice: words of the agent or a tool.
     */
    public function isWork(): bool
    {
        return $this->isItem() && $this->itemType()->filter(in_array(?, self::NO_WORK, true))->isEmpty();
    }

    /**
     * Whether the event shows that the provider answers.
     */
    public function isAnswer(): bool
    {
        return $this->isItem() && $this->itemType()->select(self::ERROR)->isEmpty();
    }

    /**
     * Whether the event is about one item of the turn.
     */
    private function isItem(): bool
    {
        return $this->line->isTextAt(self::ITEM_STARTED, self::TYPE)
            || $this->line->isTextAt(self::ITEM_COMPLETED, self::TYPE);
    }

    /**
     * What the item is, such as reasoning; none for one that does not say.
     *
     * @return Option<string>
     */
    private function itemType(): Option
    {
        return $this->line->text(self::ITEM, self::TYPE);
    }

    /**
     * What the words say is wrong with the provider; none for words about something else.
     *
     * @param  string  $words
     * @return Option<ProviderTrouble>
     */
    private static function troubleIn(string $words): Option
    {
        if (Str::contains($words, self::BUSY_WORDS, ignoreCase: true)) {
            return new Some(ProviderTrouble::Overloaded);
        }

        $isLost = Str::contains($words, self::LOST_WORDS, ignoreCase: true);

        return Option::when($isLost, ProviderTrouble::Unreachable);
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
     * Whether the failed turn's error says that Codex refused the sign-in.
     */
    public function isSignInRefused(): bool
    {
        return $this->failureMessage()->filter(CodexSignIn::isRefusalIn(...))->isDefined();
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
