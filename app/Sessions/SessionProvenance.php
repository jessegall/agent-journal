<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Actors\ActorReference;
use App\Actors\Contracts\IdentityLinkService;
use App\Agents\Models\AgentSession;
use App\Records\LinkRemoval;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionProvenance as SessionProvenanceContract;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class SessionProvenance implements SessionProvenanceContract
{
    public function __construct(
        private CurrentSession $session,
        private IdentityLinkService $links,
        private LinkRemoval $removal,
    ) {}

    public function record(Model $record): void
    {
        if ($this->session->hasSession()) {
            $this->links->link($record, new RecordIdentity(AgentSession::linkType(), $this->session->sessionId()));
        }
    }

    public function inherit(Model $record, Model $source): void
    {
        foreach ($this->links->linkedOfType($source, AgentSession::linkType()) as $origin) {
            $this->links->link($record, $origin);
        }
    }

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
        $origins = $this->links->linkedOfType($record, AgentSession::linkType());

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
        return $this->links->among($records, new RecordIdentity(AgentSession::linkType(), $sessionId));
    }

    /** @param  array<array-key, mixed>  $origins */
    private function hasUnexpectedOriginCount(array $origins): bool
    {
        return count($origins) !== 1;
    }
}
