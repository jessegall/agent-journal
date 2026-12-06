<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Drivers\DriverKey;
use App\Mcp\Concerns\Linkable;
use App\Sessions\Events\SessionSwitchRemembered;
use App\Sessions\Resources\SessionSwitchResource;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    // ----------[ Constructors ]----------

    /**
     * The session's switch, not saved yet: it is saved once a successor is remembered.
     */
    public static function create(AgentSession $session): self
    {
        $switch = new self();
        $switch->session_id = $session->id;

        return $switch;
    }

    // ----------[ Mutations ]----------

    /**
     * Saves the requested successor for when this session stops.
     */
    public function remember(DriverKey $driver, string $accountId, string $model, string $effort): void
    {
        $this->driver = $driver;
        $this->account_id = $accountId;
        $this->model = $model;
        $this->effort = $effort;
        $this->saveAndAssert();
        $this->raise(new SessionSwitchRemembered($this->session_id));
    }

    // ----------[ Transformers ]----------

    public function asResource(): SessionSwitchResource
    {
        return SessionSwitchResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }

    /**
     * The switches waiting on any session of the agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->whereRelation('session', 'agent_id', $agentId);
    }

    /**
     * The session the switch waits on.
     *
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }
}
