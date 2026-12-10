<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Sharing\Concerns\ChangesShareList;
use App\Deprecated\Sharing\Support\ShareFact;
use App\Deprecated\Sharing\Events\ShareEvent;

/**
 * The owner replaced a share's linked records at a new scope version. Raised after the transaction committed; a replay
 * or a no-op raises
 * none. The owner's open sharing pages reread on it.
 *
 * @deprecated
 */
final readonly class ShareScopeChanged implements ClientUpdate, ListSubjectFact, ShareEvent
{
    use ChangesShareList;

    public function __construct(public ShareFact $share) {}
}
