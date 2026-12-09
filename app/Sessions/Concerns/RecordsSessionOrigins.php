<?php

declare(strict_types=1);

namespace App\Sessions\Concerns;

use App\Agents\Models\AgentSession;
use App\Records\Models\Link;
use App\Resolvers\Records\KeyedLinkResolver;
use App\Resolvers\Records\TypedLinkResolver;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Model;

/**
 * Links a record a handler made to the agent session that made it, or to the sessions of the record it came from. The
 * class using it takes the request's CurrentSession named currentSession.
 */
trait RecordsSessionOrigins
{
    /**
     * Links the record to the session of the signed call; a call without a session links nothing.
     */
    private function recordSessionOrigin(Model $record): void
    {
        if ($this->currentSession->hasSession()) {
            $origin = new RecordIdentity(AgentSession::linkType(), $this->currentSession->sessionId());
            $this->linkSessionOrigin($record, $origin);
        }
    }

    /**
     * Links the record to every session the source record is linked to.
     */
    private function inheritSessionOrigins(Model $record, Model $source): void
    {
        $links = TypedLinkResolver::from($source, AgentSession::linkType())->resolve();

        foreach ($links as $link) {
            $origin = new RecordIdentity(...$link->otherSideFrom($source));
            $this->linkSessionOrigin($record, $origin);
        }
    }

    /**
     * A link that exists is left as it is.
     */
    private function linkSessionOrigin(Model $record, RecordIdentity $origin): void
    {
        $isLinked = KeyedLinkResolver::between($record, $origin)->resolve()->isNotEmpty();

        if (! $isLinked) {
            Link::createForKey($record, $origin->type, $origin->id);
        }
    }
}
