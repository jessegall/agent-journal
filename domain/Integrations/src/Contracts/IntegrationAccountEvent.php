<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Integrations\Events\IntegrationEvent;

/**
 * A fact about a connected account: every event of that subject implements it, so a listener typed on it listens to
 * all, and the pages that show the account read it again.
 *
 * @deprecated
 */
interface IntegrationAccountEvent extends ClientUpdate, IntegrationEvent, ListSubjectFact
{
    public string $accountId { get; }
}
