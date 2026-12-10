<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDraft;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Enums\CloseCause;

/**
 * Closes a document's open draft: a draft with changes becomes a published revision linked to the draft's sessions, one
 * without closes into the current revision, and the draft goes. Only closing a document, recovering it and the end of
 * a session run it, each after its own checks. Answers the close.
 *
 * @extends DocumentCommand<CloseResult>
 */
#[HandledBy(CloseDraftHandler::class)]
final readonly class CloseDraftCommand extends DocumentCommand
{
    public function __construct(
        public string $documentId,
        public string $draftId,
        public CloseCause $cause,
        public ActorReference|null $closer = null,
        public string|null $reason = null,
    ) {}
}
