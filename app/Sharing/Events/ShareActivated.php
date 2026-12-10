<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Sharing\Concerns\ChangesShareList;
use App\Sharing\Support\ShareFact;

/**
 * A share's gateway opened, so the share is readable. Raised after the transaction committed; a replay or a no-op
 * raises
 * none. The owner's open sharing pages reread on it.
 *
 * @deprecated
 */
final readonly class ShareActivated implements ClientUpdate, ListSubjectFact, ShareEvent
{
    use ChangesShareList;

    public function __construct(public ShareFact $share) {}
}
