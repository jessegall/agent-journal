<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An upload as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class UploadResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  Option<string>  $messageId
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $mimeType
     * @param  int  $size
     * @param  string  $storedPath
     * @param  Carbon  $createdAt
     * @param  Option<MessageResource>  $message
     * @param  Option<InboxResource>  $root
     * @param  bool  $isShared
     * @param  bool  $isStored
     * @param  bool  $isImage
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly Option $messageId,
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly string $storedPath,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $message,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $root,
        public readonly bool $isShared = false,
        public readonly bool $isStored = false,
        public readonly bool $isImage = false,
    ) {}
}
