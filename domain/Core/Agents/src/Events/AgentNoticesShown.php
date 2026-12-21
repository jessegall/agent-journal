<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * The work that waited for an agent was put before it.
 */
final readonly class AgentNoticesShown implements AgentNoticeEvent
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $sources  what each notice was about
     */
    public function __construct(public string $actorId, public array $sources) {}
}
