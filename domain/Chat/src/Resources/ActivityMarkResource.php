<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ActivityMarkType;
use Domain\Chat\Models\Chat;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat's activity mark as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ActivityMarkResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<ChatResource>  $chat
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly ActivityMarkType|null $type = null,
        public readonly string|null $subject = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Chat::class)]
        public readonly RelatedResource $chat = new RelatedResource(),
    ) {}
}
