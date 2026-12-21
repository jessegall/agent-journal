<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * The actor can only set preferences for a chat they belong to.
 */
final class ChatPreferenceRefused extends DomainRefusal
{
    /**
     * Refuses a preference for a chat the actor has not joined.
     */
    public static function notMember(): self
    {
        return new self('chat.not_member', __('chat.chat_preference_refused.not_member'));
    }
}
