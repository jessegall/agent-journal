<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the inbox an InboxTarget command acts on, locked, from the command's inboxId.
 *
 * @phpstan-require-implements InboxTarget
 */
trait ReadsInboxTarget
{
    /**
     * @return Option<Inbox>
     */
    public function readInboxTarget(): Option
    {
        return Some::create(InboxResolver::locking()->one($this->inboxId)->resolve());
    }
}
