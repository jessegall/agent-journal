<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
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
     * @param  Option<string>  $messageId
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $mimeType
     * @param  int  $size
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly Option $messageId,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
    ) {}
}
