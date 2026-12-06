<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Drivers\DriverKey;
use App\Mcp\Concerns\Linkable;
use App\Sessions\Resources\SessionSwitchResource;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $session_id
 * @property string $account_id
 * @property DriverKey $driver
 * @property string $model
 * @property string $effort
 *
 * @mixin \Eloquent
 */
final class SessionSwitch extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'driver' => StringValueCast::class.':'.DriverKey::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Saves the requested successor for when this session stops.
     */
    public static function remember(
        AgentSession $session,
        DriverKey $driver,
        string $accountId,
        string $model,
        string $effort,
    ): void {
        $switch = self::query()->ofSession($session->id)->first();

        if ($switch === null) {
            $switch = new self();
            $switch->session_id = $session->id;
        }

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
