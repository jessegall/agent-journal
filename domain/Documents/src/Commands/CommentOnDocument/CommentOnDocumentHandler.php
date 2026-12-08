<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnDocument;

use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\RecordCommentPoster;
use Generator;

final readonly class CommentOnDocumentHandler extends DocumentCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new DocumentReferenceScope('documentId'), DocumentResolver::SHARED_PUBLISHED)]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RecordCommentPoster $comments,

    ) {}

    public function handle(CommentOnDocumentCommand $command): Generator
    {
        $document = $this->document->resolve();

        $comment = $this->comments->commentOn(
            new RecordIdentity(Document::linkType(), $document->id),
            $command->body,
            CommentOnDocumentCommand::class,
        );

        $posted = yield from $this->childResult($comment);

        return $posted->id;
    }
}
