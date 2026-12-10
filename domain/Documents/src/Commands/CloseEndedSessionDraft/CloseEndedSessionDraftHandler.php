<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseEndedSessionDraft;

use App\Bus\Attributes\Atomic;
use App\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\CloseDraft\CloseDraftCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\RecordsSessionOrigins;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Closes the document's open draft, when it still has one.
 */
final readonly class CloseEndedSessionDraftHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('draft')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private CurrentSession $currentSession,

    ) {}

    /**
     * Closes the draft as the session's end does; a draft whose markdown cannot publish is kept as a retained draft,
     * linked to the same sessions, instead.
     *
     * @return Generator<int, CloseDraftCommand|LinkSessionOriginCommand, mixed, void>
     */
    public function handle(CloseEndedSessionDraftCommand $command): Generator
    {
        $document = $this->document->byId($command->documentId)->resolve();

        $open = $document->open_draft;

        if ($open->isEmpty()) {
            return;
        }

        $draft = $open->get();

        try {
            yield new CloseDraftCommand($document->id, $draft->id, CloseCause::Lifecycle);
        } catch (DraftMarkdownInvalid $invalid) {
            $kept = $document->createRetainedDraft($draft, $invalid->getMessage());

            foreach ($this->inheritedOriginLinksOf($kept, $draft) as $link) {
                yield $link;
            }

            $document->deleteDocumentDraft();
        }
    }
}
