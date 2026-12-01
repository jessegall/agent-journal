<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Actors\Contracts\IdentityLinks;
use App\Links\LinkRemoval;
use App\Models\Agents\AgentSession;
use App\Models\Records\Link;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Contracts\SessionProvenance as SessionProvenanceContract;
use App\Support\RecordIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class SessionProvenance implements SessionProvenanceContract
{
    public function __construct(
        private CurrentSession $session,
        private IdentityLinks $links,
        private SessionPolicyReader $policies,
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
            Link::createForKey($record, $origin->type, $origin->id);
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
}
