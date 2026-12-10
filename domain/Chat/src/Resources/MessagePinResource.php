<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Messages\Models\Message;
use App\Messages\Resources\MessageResource;
use Carbon\CarbonImmutable;
use Domain\Chat\Models\Chat;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message pin as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class MessagePinResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<ChatResource>  $chat
     * @param  RelatedResource<MessageResource>  $message
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $messageId,
        public readonly CarbonImmutable $pinnedAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Chat::class)]
        public readonly RelatedResource $chat = new RelatedResource(),
        #[RelatedResourceOf(Message::class)]
        public readonly RelatedResource $message = new RelatedResource(),
    ) {}
}
