<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDraft;

use App\Bus\Attributes\Atomic;
use App\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\RecordsSessionOrigins;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\MarkdownValidator;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Closes the draft under its document's lock, publishing a revision when it changed; invalid markdown refuses it.
 */
final readonly class CloseDraftHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'draft')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private CurrentSession $currentSession,

    ) {}

    /**
     * @return Generator<int, LinkSessionOriginCommand, mixed, CloseResult>
     */
    public function handle(CloseDraftCommand $command): Generator
    {
        $document = $this->document->byId($command->documentId)->resolve();

        $draft = $this->draftOf($document, $command->draftId);

        MarkdownValidator::publication($draft->body);
        $document->assertHasCurrentRevision();

        $base = $document->currentRevision;

        $cause = $command->cause;

        if (! $draft->hasChangesFrom($base)) {
            $close = $document->createDocumentClose(
                $draft,
                $base->number,
                $cause,
                $command->closer,
                $command->reason,
                false,
            );

            $document->deleteDocumentDraft();

            return $close->result;
        }

        $revision = $document->createDocumentRevision(
            $draft->title,
            $draft->abstract,
            $draft->body,
            $draft->author_type,
            $draft->author_id,
        );
        $close = $document->createDocumentClose(
            $draft,
            $revision->number,
            $cause,
            $command->closer,
            $command->reason,
            true,
        );

        $document->publish($revision);

        foreach ($this->inheritedOriginLinksOf($revision, $draft) as $link) {
            yield $link;
        }

        $document->deleteDocumentDraft();

        return $close->result;
    }

    /**
     * The document's open draft of this id; a draft gone or another one refuses the close.
     */
    private function draftOf(Document $document, string $draftId): DocumentDraft
    {
        $missing = DraftMissing::forDocument($document->number);

        $held = $document->open_draft->filter(static fn (DocumentDraft $open) => $open->id === $draftId);

        return $held->getOrThrow($missing);
    }
}
