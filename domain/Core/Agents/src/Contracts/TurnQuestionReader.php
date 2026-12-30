<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Dto\ChatPrompt;
use Domain\Core\Agents\Messages;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Container\Attributes\Bind;

/**
 * Says which words close a turn in a terminal, and which question in another inbox they answer.
 */
#[Bind(Messages\TurnQuestionReader::class)]
interface TurnQuestionReader
{
    /**
     * The words the turn closes with; a stop without words closes with those of the stop refused just before it.
     *
     * @param  HookCall  $call
     * @param  Option<RunOrigin>  $origin
     * @return Option<string>
     */
    public function closingWordsOf(HookCall $call, Option $origin): Option;

    /**
     * Whether the words only close an answer the agent just sent in the chat of its run, so they go nowhere.
     *
     * @param  string  $words
     * @param  string  $subject
     * @param  Option<RunOrigin>  $origin
     * @return bool
     */
    public function onlyCloseReply(string $words, string $subject, Option $origin): bool;

    /**
     * Whether the agent sent a message in the chat of its run with its tool in this turn.
     */
    public function hasSentIn(string $subject): bool;

    /**
     * The question the closing words of the run's turn answer; none when a user typed its prompt or no words go out.
     *
     * @param  HookCall  $call
     * @param  RunOrigin  $origin
     * @return Option<MessageContract>
     */
    public function questionAnsweredBy(HookCall $call, RunOrigin $origin): Option;

    /**
     * The last message the journal gave the agent to start the turn, or else the last it read. None when the agent wrote
     * it, when it stands in the agent's own chat, when it replies to another message or when a user typed the prompt; also
     * none for what a child wrote on the way without asking for an answer.
     *
     * @param  RunOrigin  $origin
     * @param  string  $chatInboxId
     * @return Option<MessageContract>
     */
    public function questionFor(RunOrigin $origin, string $chatInboxId): Option;

    /**
     * The question the journal's own prompt started the turn for, as questionFor() takes it.
     *
     * @param  ChatPrompt  $prompt
     * @return Option<MessageContract>
     */
    public function questionStartedBy(ChatPrompt $prompt): Option;
}
