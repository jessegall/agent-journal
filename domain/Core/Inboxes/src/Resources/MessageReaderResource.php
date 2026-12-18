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
 * A reader of a message as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MessageReaderResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $messageId
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  Option<MessageResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $messageId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Option $root = new None(),
    ) {}
}
