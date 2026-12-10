<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Deprecated\Accounts\Models\Account;
use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\BelongsToSession;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use App\Deprecated\Sessions\Dtos\SessionOptions;
use App\Deprecated\Sessions\Events\SessionSwitchRemembered;
use App\Deprecated\Sessions\Resources\SessionSwitchResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $session_id
 * @property string $account_id
 * @property DriverKey $driver
 * @property string $model
 * @property string $effort
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Account $account
 * @property-read AgentSession $agentSession
 * @property-read SessionOptions $options
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SessionSwitch extends JournalModel implements SessionRecord
{
    use BelongsToSession;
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
    public static function create(AgentSession $session, SessionOptions $options): self
    {
        $switch = new self();
        $switch->session_id = $session->id;
        $switch->remember($options);

        return $switch;
    }

    // ----------[ Mutations ]----------

    /**
     * Saves the requested successor for when this session stops.
     */
    public function remember(SessionOptions $options): void
    {
        $this->driver = $options->driver;
        $this->account_id = $options->accountId;
        $this->model = $options->model;
        $this->effort = $options->effort;
        $this->saveAndAssert();
        $this->raise(new SessionSwitchRemembered($this->session_id));
    }

    // ----------[ Getters ]----------

    /**
     * The record as its one Resource, the value it is sent out as.
     */
    public function asResource(): SessionSwitchResource
    {
        return SessionSwitchResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * What the session's successor runs on.
     *
     * @return Attribute<SessionOptions, never>
     */
    protected function options(): Attribute
    {
        return Accessor::get(fn () => new SessionOptions($this->driver, $this->account_id, $this->model, $this->effort));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    // ----------[ Scopes ]----------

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
     * The account the record belongs to.
     *
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
