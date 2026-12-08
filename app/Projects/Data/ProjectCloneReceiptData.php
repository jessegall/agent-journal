<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Data\Contracts\ProjectReceipt;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What the folder manager answered for a clone into a managed folder: the commit checked out, or the diagnostic of a
 * clone it refused or that failed.
 */
final class ProjectCloneReceiptData extends Data implements ProjectReceipt
{
    /**
     * @param  list<string>  $details
     */
    public function __construct(
        #[Ulid]
        public readonly string $operationId,
        public readonly string|null $commit,
        public readonly string|null $diagnostic,
        public readonly array $details = [],
    ) {}
}
