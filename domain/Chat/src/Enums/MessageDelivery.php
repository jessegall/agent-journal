<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a message the viewer wrote has come.
 */
#[TypeScript]
enum MessageDelivery: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Delivered = 'delivered';
    case Read = 'read';
    case Replied = 'replied';

    /**
     * How far the message has come to the other members.
     */
    public static function of(MessageContract $message, bool $isAgentAway): self
    {
        return match (true) {
            $message->hasAnswer() => self::Replied,
            ! $message->awaitsOthers() => self::Read,
            $isAgentAway => self::Waiting,
            default => self::Delivered,
        };
    }

    /**
     * Whether every other member has read the message.
     */
    public function isRead(): bool
    {
        return $this->isOneOf(self::Read, self::Replied);
    }

    /**
     * What the chat says of it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => __('chat.message_delivery.waiting'),
            self::Delivered => __('chat.message_delivery.delivered'),
            self::Read => __('chat.message_delivery.read'),
            self::Replied => __('chat.message_delivery.replied'),
        };
    }
}
