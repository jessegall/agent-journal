<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Skills\Models\SkillReadEntry;
use App\Resolvers\Agents\AgentResolver;
use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Skills\Contracts\SkillSessionEvent;
use App\Skills\Enums\ReadEvidence;
use App\States\Contracts\Events\RecordedChange;
use App\States\Data\ChangeOrigin;

/**
 * A session's agent read a whole skill its start handed it, the evidence that proved it, and where the read came from:
 * the saved read, the agent, and the inbox it was working in when it had one.
 */
final readonly class SkillRead implements RecordedChange, SkillEvent, SkillSessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $sessionId,
        public string $skillKey,
        public ReadEvidence $evidence,
        public int $readAtMicroseconds,
        public ChangeOrigin $origin,
    ) {}

    /**
     * Whether the recipient may be shown this read: it is still kept, and it is the recipient's own.
     */
    public function admitsRecipient(ActorReference $recipient): bool
    {
        $entry = $this->origin->permissionSubject;

        if ($entry->type !== SkillReadEntry::linkType() || ! $recipient->isAgent()) {
            return false;
        }

        return AgentResolver::one($recipient->actorId())->resolve()->hasSkillRead($entry->id);
    }
}
