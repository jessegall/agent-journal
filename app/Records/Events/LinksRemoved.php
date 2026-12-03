<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;

/**
 * Links were removed, raised inside the transaction that removed them, so whatever rested on those exact links ends
 * with them. A link made again between the same records has a new id.
 */
#[TransactionListenerConsent]
final readonly class LinksRemoved implements LinkEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<string>  $linkIds
     */
    public function __construct(public array $linkIds) {}
}
