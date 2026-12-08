<?php

declare(strict_types=1);

namespace App\Mcp\Models;

use App\Actors\Contracts\ActorVisibility;
use App\Agents\AgentContext;
use App\Mcp\Concerns\Linkable;
use App\Mcp\Resources\RetainedPageResource;
use App\Models\Support\AgentSessionScope;
use App\Models\Support\Contracts\Prunable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property list<string> $references
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class RetainedPage extends JournalModel implements Prunable, RootModel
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
    public static function create(AgentContext $agent, array $references, CarbonImmutable $expiresAt): self
    {
        $page = new self();
        $page->agent_id = $agent->agentId;
        $page->session_id = $agent->sessionId;
        $page->references = $references;
        $page->expires_at = $expiresAt;
        $page->save();

        return $page;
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

    /**
     * The pages that have not expired at the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unexpiredAt(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('expires_at', '>=', $moment);
    }
}
