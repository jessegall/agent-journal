<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Resources\SessionSwitchResource;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $session_id
 * @property string $account_id
 * @property string $driver
 * @property string $model
 * @property string $effort
 *
 * @mixin \Eloquent
 */
final class SessionSwitch extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    // ----------[ Mutations ]----------

    /**
     * Saves the requested successor for when this session stops.
     */
    public static function remember(
        AgentSession $session,
        string $driver,
        string $accountId,
        string $model,
        string $effort,
    ): void {
        $switch = self::findFor($session) ?? new self();
        $switch->session_id = $session->id;
        $switch->driver = $driver;
        $switch->account_id = $accountId;
        $switch->model = $model;
        $switch->effort = $effort;
        $switch->saveAndAssert();
    }

    // ----------[ Transformers ]----------

    public function asResource(): SessionSwitchResource
    {
        return SessionSwitchResource::from($this);
    }

    // ----------[ Queries ]----------

    public static function findFor(AgentSession $session): self|null
    {
        return self::query()->ofSession($session->id)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }
}
