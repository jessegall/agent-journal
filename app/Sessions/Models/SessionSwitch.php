<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Support\Eloquent\JournalModel;

/**
 * @property string $session_id
 * @property string $account_id
 * @property string $driver
 * @property string $model
 * @property string $effort
 *
 * @mixin \Eloquent
 */
final class SessionSwitch extends JournalModel
{
    public static function remember(
        AgentSession $session,
        string $driver,
        string $accountId,
        string $model,
        string $effort,
    ): void {
        $switch = self::findFor($session) ?? new self;
        $switch->session_id = $session->id;
        $switch->driver = $driver;
        $switch->account_id = $accountId;
        $switch->model = $model;
        $switch->effort = $effort;
        $switch->saveAndAssert();
    }

    public static function findFor(AgentSession $session): self|null
    {
        return self::query()->where('session_id', $session->id)->first();
    }
}
