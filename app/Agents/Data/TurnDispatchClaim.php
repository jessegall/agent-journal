<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Sessions\Models\TurnDispatch;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Data;

/**
 * A dispatch the dispatcher took: the request it starts and the claim its child proves it holds the dispatch with.
 *
 * @deprecated
 */
final class TurnDispatchClaim extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Uuid]
        public readonly string $claim,
    ) {}

    /**
     * The claim of a dispatch the dispatcher just took.
     */
    public static function ofDispatch(TurnDispatch $dispatch): self
    {
        return new self($dispatch->id, (string) $dispatch->claim);
    }
}
