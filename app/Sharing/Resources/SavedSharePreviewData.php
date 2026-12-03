<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Sharing\Concerns\OptionalOrMissing;
use App\Sharing\Models\SharePreview;
use App\Sharing\Support\Share\Data\ShareSelectedTarget;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's last saved preview of a root that is still open: its id and digest to confirm it with, the records
 * it selected and when it expires.
 */
#[TypeScript]
final class SavedSharePreviewData extends Resource
{
    use OptionalOrMissing;

    /**
     * @param  list<string>  $selectedIds
     */
    public function __construct(
        public readonly string $id,
        public readonly string $digest,
        public readonly array $selectedIds,
        public readonly string $expiresAt,
    ) {}

    public static function fromPreview(SharePreview $preview): self
    {
        $selectedIds = array_map(fn (ShareSelectedTarget $target) => $target->record->id, $preview->selection->items());

        return new self(
            $preview->id,
            $preview->checksum,
            $selectedIds,
            $preview->expires_at->toIso8601String(),
        );
    }
}
