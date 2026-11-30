<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;
use App\Connections\Integrations\Enums\HookRunStatus;

/**
 * A module hook's run for one account fact was sent or refused, after the run was saved; it carries ids only.
 */
final readonly class IntegrationHookRunRecorded implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $runId, public string $accountId, public HookRunStatus $status) {}
}
