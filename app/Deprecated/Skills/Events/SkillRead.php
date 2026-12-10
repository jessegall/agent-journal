<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Skills\Contracts\SkillSessionEvent;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Models\SkillReadEntry;
use App\Deprecated\States\Contracts\Events\RecordedChange;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Skills\Events\SkillEvent;

/**
 * A session's agent read a whole skill its start handed it, the evidence that proved it, and where the read came from:
 * the saved read, the agent, and the inbox it was working in when it had one.
 *
 * @deprecated
 */
final readonly class SkillRead implements RecordedChange, SkillEvent, SkillSessionEvent
{
    public function __construct(
        public string $sessionId,
        public string $skillKey,
        public ReadEvidence $evidence,
        public int $readAtMicroseconds,
        public ChangeOrigin $origin,
    ) {}

    /**
     * Whether this read is still kept and was made by the agent of this recipient.
     */
    public function isReadBy(ActorReference $recipient): bool
    {
        $entry = $this->origin->permissionSubject;

        if ($this->hasWrongEntryType($entry)) {
            return false;
        }

        $agent = AgentResolver::option($recipient->actorId())->resolve();

        return $agent->filter(static fn (Agent $found) => $found->hasSkillRead($entry->id))->isDefined();
    }

    private function hasWrongEntryType(RecordIdentity $entry): bool
    {
        return $entry->type !== SkillReadEntry::linkType();
    }
}
