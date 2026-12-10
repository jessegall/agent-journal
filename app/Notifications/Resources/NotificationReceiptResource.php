<?php

declare(strict_types=1);

namespace App\Notifications\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Notifications\Models\NotificationOccurrence;
use App\Notifications\Models\NotificationScope;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notification receipt as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationReceiptResource extends Resource
{
    /**
     * @param  RelatedResource<NotificationOccurrenceResource>  $occurrence
     * @param  RelatedResource<NotificationScopeResource>  $scope
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $occurrenceId,
        public readonly int $sequence,
        public readonly CarbonImmutable|null $readAt = null,
        public readonly CarbonImmutable|null $hiddenAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        #[RelatedResourceOf(NotificationOccurrence::class)]
        public readonly RelatedResource $occurrence = new RelatedResource(),
        #[RelatedResourceOf(NotificationScope::class)]
        public readonly RelatedResource $scope = new RelatedResource(),
    ) {}
}
