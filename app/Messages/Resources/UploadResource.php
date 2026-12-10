<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Messages\Models\Message;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An upload as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class UploadResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<MessageResource>  $message
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Ulid]
        public readonly string|null $messageId,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Message::class)]
        public readonly RelatedResource $message = new RelatedResource(),
    ) {}
}
