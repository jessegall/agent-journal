<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Integrations\Events\IntegrationEvent;
use Domain\Integrations\IntegrationEntity;

/**
 * A fact about a connected account: every event of that subject implements it, so a listener typed on it listens to
 * all, and the pages that show the account read it again.
 */
interface IntegrationAccountEvent extends ClientUpdate, IntegrationEntity, IntegrationEvent, ListSubjectFact
{
    public string $accountId { get; }
}
