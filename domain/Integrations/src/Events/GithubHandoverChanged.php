<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use Domain\Integrations\Enums\GithubHandoverStatus;

/**
 * An owner asked for a GitHub CLI handover, or its script handed the login over.
 *
 * @deprecated
 */
final readonly class GithubHandoverChanged implements IntegrationEvent
{
    public function __construct(public string $handoverId, public GithubHandoverStatus $status) {}
}
