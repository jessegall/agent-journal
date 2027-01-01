<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Options\Option;

/**
 * Says which messages the running turn of an agent took, for what it writes to someone from outside.
 */
interface TurnMessagesSource
{
    /**
     * The ids of the messages the writer took in its turn; none when nobody from outside reads the inbox, or the turn
     * did not begin with a message; none at all when what it took cannot be told.
     *
     * @param  string  $inboxId
     * @param  string  $writerId
     * @return Option<list<string>>
     */
    public function takenBy(string $inboxId, string $writerId): Option;
}
