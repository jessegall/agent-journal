<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Models\SessionTurn;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A turn origin receipt as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TurnOriginReceiptResource extends Resource
{
    /**
     * @param  RelatedResource<SessionTurnResource>  $turn
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $originKey,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(SessionTurn::class)]
        public readonly RelatedResource $turn = new RelatedResource(),
    ) {}
}
