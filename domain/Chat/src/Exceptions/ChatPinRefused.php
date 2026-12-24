<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A refusal to pin something at the top of a chat or to close a pin there.
 */
final class ChatPinRefused extends DomainRefusal
{
    /**
     * The refusal for a record or message that cannot be opened from the chat.
     */
    public static function gone(): self
    {
        return new self('chat_pin.gone', __('chat.pin_refused.gone'));
    }

    /**
     * The refusal for an agent that pins a record or a message of the journal, which the dock is for.
     */
    public static function recordBelongsInDock(): self
    {
        return new self('chat_pin.record_belongs_in_dock', __('chat.pin_refused.record_belongs_in_dock'));
    }

    /**
     * The refusal for an agent that pins one more than the agents of a chat may have there.
     *
     * @param  list<string>  $destinations  what the pins of the agents open
     * @return self
     */
    public static function agentsFull(array $destinations): self
    {
        $pinned = implode(', ', $destinations);

        return new self('chat_pin.full', __('chat.pin_refused.full', ['pinned' => $pinned]));
    }

    /**
     * The refusal for a pin of another chat.
     */
    public static function wrongChat(): self
    {
        return new self('chat_pin.not_in_this_chat', __('chat.pin_refused.not_pinned'));
    }

    /**
     * The refusal for closing what is not pinned in the chat.
     */
    public static function notPinned(): self
    {
        return new self('chat_pin.not_pinned', __('chat.pin_refused.not_pinned'));
    }

    /**
     * The refusal for an agent that changes or closes what a user or another agent pinned.
     */
    public static function ofAnother(): self
    {
        return new self('chat_pin.of_another', __('chat.pin_refused.of_another'));
    }

    /**
     * The refusal for an agent that works in no chat.
     */
    public static function noChat(): self
    {
        return new self('chat_pin.no_chat', __('chat.pin_refused.no_chat'));
    }
}
