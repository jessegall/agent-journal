<?php

declare(strict_types=1);

namespace Domain\Documents\Policies;

use App\Access\Contracts\WorkspacePolicy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Sessions\SessionProvenance;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Who may act on Document records; the grant decides, and a retained draft is recovered only by an administrator of
 * documents, the session that kept it, or the actor whose child session kept it and ended.
 */
final readonly class DocumentPolicy implements WorkspacePolicy
{
    public function __construct(private Gate $gate, private SessionProvenance $provenance) {}

    public static function model(): string
    {
        return Document::class;
    }

    public function recoverDrafts(Actor $caller, RetainedDraftAddress $draft): Response
    {
        $document = DocumentResolver::option($draft->documentId)->resolve();
        $kept = $document->flatMap(static fn (Document $found) => $found->retainedDraftOf($draft->draftId));
        $isRecoverable = $kept->filter(fn (RetainedDraft $found) => $this->canRecover($caller, $found))->isDefined();

        if ($isRecoverable) {
            return Response::allow();
        }

        return Response::deny('Only an administrator or the session that kept this draft reads it.');
    }

    private function canRecover(Actor $caller, RetainedDraft $draft): bool
    {
        $administers = $this->gate->forUser($caller)->allows(AccessType::AdministerDocuments->ability(), Document::class);
        $isKeepingSession = $this->provenance->isFromCurrentSession($draft);
        $isChildSession = $this->provenance->isFromEndedChildSession($draft, ActorReference::of($caller));

        return $administers || $isKeepingSession || $isChildSession;
    }
}
