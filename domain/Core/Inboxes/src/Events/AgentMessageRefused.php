<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\OutlivesRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A guard refused what an agent wrote or did with an inbox; raised also when the change around it is undone.
 */
final readonly class AgentMessageRefused implements OutlivesRefusal
{
    /**
     * @param  string  $writerId
     * @param  string  $reason  what the guard said
     * @param  bool  $isAnswered  whether the agent's call was answered with the reason already
     * @param  list<string>  $memberIds  who is in the inbox, or would be in it
     * @param  Option<string>  $inboxId  none for an inbox that was not made
     * @param  Option<string>  $body  the words that were not saved; none for an inbox or a member
     */
    public function __construct(
        public string $writerId,
        public string $reason,
        public bool $isAnswered = false,
        public array $memberIds = [],
        public Option $inboxId = new None(),
        public Option $body = new None(),
    ) {}
}
