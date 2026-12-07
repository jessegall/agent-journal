<?php

declare(strict_types=1);

namespace Domain\Documents\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Sessions\SessionProvenance;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Who may read or recover a retained draft: an administrator of documents, the session that kept it, or the actor
 * whose child session kept it and ended.
 */
final readonly class RetainedDraftPolicy implements Policy
{
    public function __construct(private Gate $gate, private SessionProvenance $provenance) {}

    public static function model(): string
    {
        return RetainedDraft::class;
    }

    public function read(Actor $caller, RetainedDraft $draft): Response
    {
        return $this->decide($caller, $draft);
    }

    public function edit(Actor $caller, RetainedDraft $draft): Response
    {
        return $this->decide($caller, $draft);
    }

    private function decide(Actor $caller, RetainedDraft $draft): Response
    {
        $administers = $this->gate->forUser($caller)->allows(AccessType::AdministerDocuments->ability(), Document::class);
        $isKeepingSession = $this->provenance->isFromCurrentSession($draft);
        $isChildSession = $this->provenance->isFromEndedChildSession($draft, ActorReference::of($caller));

        if ($this->canReadDraft($administers, $isKeepingSession, $isChildSession)) {
            return Response::allow();
        }

        return Response::deny('Only an administrator or the session that kept this draft reads it.');
    }

    private function canReadDraft(bool $administers, bool $isKeepingSession, bool $isChildSession): bool
    {
        return $administers || $isKeepingSession || $isChildSession;
    }
}
