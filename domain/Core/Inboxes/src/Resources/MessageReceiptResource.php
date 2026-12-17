<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * What one member did with a message.
 */
final class MessageReceiptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $messageId
     * @param  string  $actorId
     * @param  Option<string>  $lastTurnId  the turn the message was last shown in; none before it was shown in one
     * @param  Option<string>  $answerId  the reply that answered it; none before a written answer
     * @param  Option<string>  $answeredAt  when it was answered or acknowledged; none before
     */
    public function __construct(
        public readonly string $id,
        public readonly string $messageId,
        public readonly string $actorId,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $lastTurnId,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $answerId,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $answeredAt,
    ) {}
}
