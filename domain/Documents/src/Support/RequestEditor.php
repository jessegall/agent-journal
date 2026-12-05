<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Sessions\Contracts\SessionProvenance;
use Domain\Documents\Models\DocumentDraft;
use Illuminate\Container\Attributes\Scoped;

/**
 * The editor of this request: its actor, and for an agent the session of its signed call; a user has no session.
 */
#[Scoped]
final readonly class RequestEditor
{
    public function __construct(private CurrentActor $actors, private SessionProvenance $provenance) {}

    public function editor(): ActorReference
    {
        return $this->actors->actor();
    }

    public function isEditing(DocumentDraft $draft): bool
    {
        $editor = $this->editor();

        return $draft->isEditedBy($editor)
            && ($this->actors->startProfileAuthority()->isEmpty() || $this->provenance->isFromCurrentSession($draft));
    }
}
