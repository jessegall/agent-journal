<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Support\Share\ShareLocation;
/**
 * Where a page of one relation goes on: its place and the provider's continuation after it. It travels signed, as
 * ShareCursorSigner writes it.
 *
 * @deprecated
 */
final readonly class ShareCursor
{
    public function __construct(
        public ShareLocation $location,
        public string $continuation,
    ) {}

    /**
     * Whether this cursor was made for the same share, scope version, path, relation and order.
     */
    public function belongsTo(ShareLocation $expected): bool
    {
        return $this->location->isSameAs($expected);
    }
}
