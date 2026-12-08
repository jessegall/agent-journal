<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Data\Contracts\ProjectReceipt;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What the folder manager read of a folder's Git, never changing it: the commit and the full branch ref HEAD names,
 * either absent where Git has none, or the diagnostic of a repository it could not read.
 */
final class GitObservationReceiptData extends Data implements ProjectReceipt
{
    public function __construct(
        #[Ulid]
        public readonly string $operationId,
        public readonly string|null $commit = null,
        public readonly string|null $branch = null,
        public readonly string|null $diagnostic = null,
    ) {}
}
