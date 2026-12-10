<?php

declare(strict_types=1);

namespace Domain\Documents\Concerns;

use App\Agents\Models\AgentSession;
use App\Models\Support\Contracts\Identifiable;
use App\Records\Models\Link;
use App\Resolvers\Records\TypedLinkResolver;
use App\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Model;

/**
 * Names the links of a record a handler made to the agent session that made it, or to the sessions of the record it
 * came from, for the handler to yield. The class using it takes the request's CurrentSession named currentSession.
 *
 * @deprecated
 */
trait RecordsSessionOrigins
{
    /**
     * The link of the record to the session of the signed call; a call without a session links nothing.
     *
     * @return list<LinkSessionOriginCommand>
     */
    private function sessionOriginLinksOf(Model&Identifiable $record): array
    {
        if (! $this->currentSession->hasSession()) {
            return [];
        }

        $origin = new RecordIdentity(AgentSession::linkType(), $this->currentSession->sessionId());

        return [new LinkSessionOriginCommand(RecordIdentity::of($record), $origin)];
    }

    /**
     * The links of the record to every session the source record is linked to.
     *
     * @return list<LinkSessionOriginCommand>
     */
    private function inheritedOriginLinksOf(Model&Identifiable $record, Model $source): array
    {
        $links = TypedLinkResolver::from($source, AgentSession::linkType())->resolve();
        $identity = RecordIdentity::of($record);
        $commands = [];

        foreach ($links as $link) {
            $origin = new RecordIdentity(...$link->otherSideFrom($source));
            $commands[] = new LinkSessionOriginCommand($identity, $origin);
        }

        return $commands;
    }
}
