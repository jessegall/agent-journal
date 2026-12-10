<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share\Data;

use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One linked record the owner selected in a preview: the record, the link it was reached by and the version of it
 * that was published when the preview was saved.
 *
 * @deprecated
 */
final class ShareSelectedTarget extends Data
{
    public function __construct(
        public readonly RecordIdentity $record,
        #[Ulid]
        public readonly string $linkId,
        public readonly string $publicationVersion,
    ) {}
}
