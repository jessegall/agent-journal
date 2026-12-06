<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Drafts\DraftReader as DraftReaderContract;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\RetainedDraftResolver;

final readonly class DraftReader implements DraftReaderContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private RetainedDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private SessionProvenance $provenance,

    ) {}

    public function canAdminister(): bool
    {
        return $this->actors->hasActor()
            && $this->authorizer->isAuthorizedForModel(Document::class, AccessType::AdministerDocuments);
    }

    public function draft(string $id): RetainedDraftView
    {
        return $this->requireReadable($id)->view;
    }

    public function requireReadable(string $id): RetainedDraft
    {
        $actor = $this->actors->actor();
        $unavailable = DraftMissing::unavailable();
        $draft = $this->draft->recoverableWithId($id)->refusing($unavailable)->one()->resolve();

        if (! $this->canRead($draft, $actor)) {
            throw DraftMissing::unavailable();
        }

        return $draft;
    }

    private function canRead(RetainedDraft $draft, ActorReference $actor): bool
    {
        return $this->canAdminister() || $this->provenance->isFromCurrentSession($draft)
            || $this->provenance->isFromEndedChildSession($draft, $actor);
    }
}
