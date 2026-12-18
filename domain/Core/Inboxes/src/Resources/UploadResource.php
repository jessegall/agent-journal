<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An upload as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class UploadResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $mimeType
     * @param  int  $size
     * @param  string  $storedPath
     * @param  Carbon  $createdAt
     * @param  Option<string>  $messageId
     * @param  Option<MessageResource>  $message
     * @param  Option<InboxResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly string $storedPath,
        public readonly Carbon $createdAt,
        public readonly Option $messageId = new None(),
        public readonly Option $message = new None(),
        public readonly Option $root = new None(),
        public readonly bool $isShared = false,
        public readonly bool $isStored = false,
    ) {}
}
