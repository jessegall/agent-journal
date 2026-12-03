<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Sessions\Contracts\SessionProvenance;
use Domain\Documents\Contracts\Drafts\DraftReader as DraftReaderContract;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Policies\DocumentAdministrationPolicy;

final readonly class DraftReader implements DraftReaderContract
{
    public function __construct(
        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private SessionProvenance $provenance,
    ) {}

    public function canAdminister(): bool
    {
        return $this->actors->hasActor() && $this->authorizer->filterActions(
            DocumentAdministrationPolicy::class,
            Document::class,
            [AccessType::Edit],
        ) !== [];
    }

    public function draft(string $id): RetainedDraftView
    {
        return $this->requireReadable($id)->view;
    }

    public function requireReadable(string $id): RetainedDraft
    {
        $this->actors->actor();
        $draft = RetainedDraft::query()->forRecovery()->findOr($id, DraftMissing::throwing()->unavailable());

        if (! $this->canAdminister() && ! $this->provenance->isFromCurrentSession($draft)) {
            throw DraftMissing::unavailable();
        }

        return $draft;
    }
}
