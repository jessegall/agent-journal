<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Support\LinkRemoval;
use App\Deprecated\Models\Support\LinkCondition;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Records\TypedLinkResolver;
use App\Deprecated\Sessions\Contracts\CurrentSession;
use App\Deprecated\Sessions\Contracts\SessionOriginProvider as ProviderContract;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated
 */
final readonly class SessionOriginProvider implements ProviderContract
{
    public function __construct(
        private CurrentSession $session,
        private LinkRemoval $removal,
    ) {}

    public function forget(Model $record): void
    {
        $this->removal->forgetModels([$record]);
    }

    public function isFromCurrentSession(Model $record): bool
    {
        if (! $this->session->hasSession()) {
            return false;
        }

        return $this->fromSession($record->newQuery(), $this->session->sessionId())
            ->whereKey($record->getKey())
            ->exists();
    }

    public function isFromEndedChildSession(Model $record, ActorReference $actor): bool
    {
        $origins = $this->originsOf($record);

        if ($this->hasUnexpectedOriginCount($origins)) {
            return false;
        }

        $origin = $origins[0];
        $session = AgentSessionResolver::option($origin->id)->resolve();

        return $session->isDefined() && $this->belongsToEndedChild($session->get(), $actor);
    }

    private function belongsToEndedChild(AgentSession $session, ActorReference $actor): bool
    {
        if (! $session->hasEnded()) {
            return false;
        }

        $agent = $session->agent;
        $parentId = $agent->parent_agent_id;

        return $parentId !== null && $actor->isAgentOf($parentId);
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $records
     */
    public function limitToCurrentSession(Builder $records): void
    {
        $this->fromSession($records, $this->session->sessionId());
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $records
     * @return Builder<T>
     */
    public function fromSession(Builder $records, string $sessionId): Builder
    {
        return LinkCondition::linkedTo($records, AgentSession::linkType(), $sessionId);
    }

    /**
     * The sessions the record is linked to.
     *
     * @return list<RecordIdentity>
     */
    private function originsOf(Model $record): array
    {
        $links = TypedLinkResolver::from($record, AgentSession::linkType())->resolve();

        $origins = $links->map(fn (Link $link) => new RecordIdentity(...$link->otherSideFrom($record)));

        return array_values($origins->all());
    }

    /**
     * @param  array<array-key, mixed>  $origins
     */
    private function hasUnexpectedOriginCount(array $origins): bool
    {
        return count($origins) !== 1;
    }
}
