<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents\Messages;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Container\Attributes\Bind;

/**
 * Finds the question in another inbox that the closing words of a turn in a terminal go to.
 */
#[Bind(Messages\TurnQuestionReader::class)]
interface TurnQuestionReader
{
    /**
     * The last message the journal gave the agent to start the turn, or else the last it read. None when the agent wrote
     * it, when it stands in the agent's own chat or when it replies to another message.
     *
     * @param  string  $actorId
     * @param  string  $chatInboxId
     * @param  list<string>  $givenMessageIds
     * @return Option<MessageContract>
     */
    public function questionFor(string $actorId, string $chatInboxId, array $givenMessageIds): Option;
}
