<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandTransaction;
use App\Models\Support\LinkCondition;
use App\Records\LinkRemoval;
use App\Records\LinkTypeRegistry;
use App\Records\Models\Link;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Records\KeyedLinkResolver;
use App\Resolvers\Records\TypedLinkResolver;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionProvenance as SessionProvenanceContract;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class SessionProvenance implements SessionProvenanceContract
{
    public function __construct(
        private CurrentSession $session,
        private LinkRemoval $removal,
        private LinkTypeRegistry $types,
        private CommandTransaction $transaction,
    ) {}

    public function record(Model $record): void
    {
        if ($this->session->hasSession()) {
            $origin = new RecordIdentity(AgentSession::linkType(), $this->session->sessionId());
            $this->link($record, $origin);
        }
    }

    public function inherit(Model $record, Model $source): void
    {
        foreach (self::originsOf($source) as $origin) {
            $this->link($record, $origin);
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
        $origins = self::originsOf($record);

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
     * Links the record to the session inside the running bus command; a link that exists is left as it is.
     */
    private function link(Model $record, RecordIdentity $origin): void
    {
        $this->transaction->assertRunning($record->getConnection());
        $this->types->requireRegistered($origin->type);

        $isLinked = KeyedLinkResolver::between($record, $origin)->resolve()->isNotEmpty();

        if (! $isLinked) {
            Link::createForKey($record, $origin->type, $origin->id);
        }
    }

    /**
     * The sessions the record is linked to.
     *
     * @return list<RecordIdentity>
     */
    private static function originsOf(Model $record): array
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
