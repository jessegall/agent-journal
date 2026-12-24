<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use Domain\Core\Inboxes\Enums\InboxAccess;

/**
 * An actor in an inbox, as other domains get it.
 */
interface InboxMemberContract extends ApiRecord
{
    /**
     * The inbox.
     */
    public string $inboxId { get; }

    /**
     * Who takes part in it.
     */
    public string $actorId { get; }

    /**
     * Whether they write in it or only read along.
     */
    public InboxAccess $access { get; }
}
