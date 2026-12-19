<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MessageReactionContract;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A reaction an actor gave a message.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class MessageReactionResource extends JournalResource implements MessageReactionContract
{
    /**
     * @param  string  $id
     * @param  string  $messageId
     * @param  string  $actorId
     * @param  Reaction  $reaction
     * @param  Carbon  $createdAt
     * @param  Option<MessageResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $messageId,
        public readonly string $actorId,
        public readonly Reaction $reaction,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $root,
    ) {}
}
