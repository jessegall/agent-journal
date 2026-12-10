<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Sharing\Concerns\ChangesShareList;
use App\Deprecated\Sharing\Support\ShareFact;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * The owner revoked a share or dismissed a proposal. Raised after the transaction committed; a replay or a no-op raises
 * none. The owner's open sharing pages reread on it, and every open page drops what the share may have shown first.
 *
 * @deprecated
 */
final readonly class ShareRevoked implements ClientUpdate, ListSubjectFact, ShareEvent
{
    use ChangesShareList;

    public function __construct(public ShareFact $share) {}
}
