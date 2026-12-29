<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Options\Option;

/**
 * What another domain adds that can refuse what an agent writes; never asked about a user or the journal.
 */
interface AgentMessageGuard
{
    /**
     * The code of the refusal of a message a guard held back.
     */
    public const string REFUSAL = 'inbox.message_held_back';

    /**
     * How the agent is to say it instead, when it may not write in the inbox; none when it may.
     *
     * @param  string  $writerId
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function refusalOf(string $writerId, string $inboxId): Option;

    /**
     * Why the agent may not make an inbox with these members; none when it may.
     *
     * @param  string  $writerId
     * @param  list<string>  $memberIds
     * @return Option<string>
     */
    public function refusalToOpen(string $writerId, array $memberIds): Option;

    /**
     * Why the agent may not add the member to the inbox; none when it may.
     *
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  string  $memberId
     * @return Option<string>
     */
    public function refusalToAdd(string $writerId, string $inboxId, string $memberId): Option;
}
