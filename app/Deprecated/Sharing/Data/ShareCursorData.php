<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Support\Share\ShareCursor;
use App\Deprecated\Sharing\Support\Share\ShareLocation;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A page cursor as its signed text carries it: what ShareCursor holds, by its property names.
 *
 * @deprecated
 */
final class ShareCursorData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $shareId,
        public readonly int $scopeVersion,
        public readonly string $path,
        public readonly string $relation,
        public readonly string $ordering,
        public readonly string $continuation,
    ) {}

    public static function fromShareCursor(ShareCursor $cursor): self
    {
        return new self(
            $cursor->location->shareId,
            $cursor->location->scopeVersion,
            $cursor->location->path,
            $cursor->location->relation,
            $cursor->location->ordering,
            $cursor->continuation,
        );
    }

    public function cursor(): ShareCursor
    {
        $location = new ShareLocation(
            $this->shareId,
            $this->scopeVersion,
            $this->path,
            $this->relation,
            $this->ordering,
        );

        return new ShareCursor($location, $this->continuation);
    }
}
