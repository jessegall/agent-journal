<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A refusal to dock, pin or close a card in a chat.
 */
final class DockItemRefused extends DomainRefusal
{
    /**
     * The refusal for a seventh card when every open card is pinned or waits.
     */
    public static function chatFull(): self
    {
        return new self('dock_item.no_room', __('chat.dock_item_refused.no_room'));
    }

    /**
     * The refusal for someone outside the chat changing its cards.
     */
    public static function notMember(): self
    {
        return new self('dock_item.not_member', __('chat.dock_item_refused.not_member'));
    }

    /**
     * The refusal for a record that belongs to another chat.
     */
    public static function wrongChat(): self
    {
        return new self('dock_item.not_in_this_chat', __('chat.dock_item_refused.gone'));
    }

    /**
     * The refusal for an agent closing a pinned card.
     */
    public static function pinned(): self
    {
        return new self('dock_item.pinned', __('chat.dock_item_refused.pinned'));
    }

    /**
     * The refusal for an agent closing a card that waits for the user.
     */
    public static function waiting(): self
    {
        return new self('dock_item.waiting', __('chat.dock_item_refused.waiting'));
    }

    /**
     * The refusal for an agent that works in no chat.
     */
    public static function noChat(): self
    {
        return new self('dock_item.no_chat', __('chat.dock_item_refused.no_chat'));
    }

    /**
     * The refusal for closing a record that is not docked in the chat.
     */
    public static function notDocked(): self
    {
        return new self('dock_item.not_docked', __('chat.dock_item_refused.not_docked'));
    }
}
