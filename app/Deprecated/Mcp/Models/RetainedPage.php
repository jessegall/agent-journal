<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Models;

use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Agents\AgentContext;
use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Mcp\Resources\RetainedPageResource;
use App\Deprecated\Models\Support\AgentSessionScope;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property list<string> $references
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AgentSession $agentSession
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class RetainedPage extends JournalModel implements Prunable
{
    use Linkable;
    use MassPrunable;

    protected $table = 'core_mcp_retained_pages';

    /**
     * @return array<string, string>
     *
     * @column references list<string>
     */
    protected function casts(): array
    {
        return [
            'references' => 'array',
            'expires_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::addGlobalScope(new AgentSessionScope(
            static fn (): ActorVisibility => Container::getInstance()->make(ActorVisibility::class),
            static fn (): AgentContext => Container::getInstance()->make(AgentContext::class),
        ));
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the page's references for the calling session until they expire.
     *
     * @param  list<string>  $references
     */
    public static function create(AgentSession $session, array $references, CarbonImmutable $expiresAt): self
    {
        $page = new self();
        $page->agent_id = $session->agent_id;
        $page->session_id = $session->id;
        $page->references = $references;
        $page->expires_at = $expiresAt;
        $page->save();

        return $page;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the page had expired at the moment.
     */
    public function isExpiredAt(CarbonImmutable $moment): bool
    {
        return $this->expires_at->lessThan($moment);
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RetainedPageResource
    {
        return RetainedPageResource::from($this);
    }

    /**
     * Pages past their expiry, of every session, for the daily prune.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->withoutGlobalScope(AgentSessionScope::class)->expired();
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
     * The pages past their expiry.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->where('expires_at', '<', CarbonImmutable::now());
    }
}
