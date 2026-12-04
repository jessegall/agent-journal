<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Data;

/**
 * A dispatch the dispatcher took: the request it starts and the claim its child proves it holds the dispatch with.
 */
final class TurnDispatchClaim extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Uuid]
        public readonly string $claim,
    ) {}
}
