<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Models\SessionTurn;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * A turn dispatch as it is sent out: the one value the model gives through asResource(). Its request and claim stay
 * on the server.
 *
 * @deprecated
 */
final class TurnDispatchResource extends Resource
{
    /**
     * @param  RelatedResource<SessionTurnResource>  $turn
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable|null $dueAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(SessionTurn::class)]
        public readonly RelatedResource $turn = new RelatedResource(),
    ) {}
}
