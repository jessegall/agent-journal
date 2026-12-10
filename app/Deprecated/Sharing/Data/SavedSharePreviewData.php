<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Concerns\OptionalOrMissing;
use App\Deprecated\Sharing\Models\SharePreview;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's last saved preview of a root that is still open: its id and digest to confirm it with, the records
 * it selected and when it expires.
 *
 * @deprecated
 */
#[TypeScript]
final class SavedSharePreviewData extends Data
{
    use OptionalOrMissing;

    /**
     * @param  list<string>  $selectedIds
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $digest,
        public readonly array $selectedIds,
        public readonly CarbonImmutable $expiresAt,
    ) {}

    public static function fromPreview(SharePreview $preview): self
    {
        $previewResource = $preview->asResource();

        $selectedIds = array_map(fn (ShareSelectedTarget $target) => $target->record->id, $preview->selection->items());

        return new self(
            $previewResource->id,
            $previewResource->digest,
            $selectedIds,
            $previewResource->expiresAt,
        );
    }
}
