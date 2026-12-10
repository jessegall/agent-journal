<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Sharing\Concerns\ChangesShareList;
use App\Sharing\Support\ShareFact;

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
