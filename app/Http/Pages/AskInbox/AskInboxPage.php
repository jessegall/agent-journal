<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Asks\Data\AskCard;
use App\Http\Pages\Page;

/**
 * What the asks pages share: where an ask stands, in the words the list and the reader both use.
 */
abstract readonly class AskInboxPage extends Page
{
    /**
     * Where the ask stands: Needs your reply while it waits on the reader, else Open or Closed.
     */
    protected function statusOf(AskCard $card): string
    {
        return match (true) {
            $card->isObligation => 'Needs your reply',
            $card->isOpen => 'Open',
            default => 'Closed',
        };
    }
}
