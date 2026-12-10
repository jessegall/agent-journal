<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use App\Messages\Models\Message;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message handling as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class MessageHandlingResource extends Resource
{
    /**
     * @param  RelatedResource<MessageResource>  $message
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $messageId,
        public readonly string $readerType,
        #[Ulid]
        public readonly string $readerId,
        #[MapInputName('exclusive')]
        public readonly bool $isExclusive,
        public readonly CarbonImmutable $grantedAt,
        public readonly CarbonImmutable|null $deliveredAt = null,
        #[RelatedResourceOf(Message::class)]
        public readonly RelatedResource $message = new RelatedResource(),
    ) {}
}
