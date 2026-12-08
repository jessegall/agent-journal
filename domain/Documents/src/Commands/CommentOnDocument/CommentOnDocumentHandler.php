<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnDocument;

use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RecordCommentPoster;
use Generator;

final readonly class CommentOnDocumentHandler extends DocumentCommandHandler
{
    use InteractsWithBus;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RecordCommentPoster $comments,

    ) {}

    public function handle(CommentOnDocumentCommand $command): Generator
    {
        $reference = RecordReference::idOrNumber($command->documentId);
        $id = $this->id($reference);
        $comment = $this->comments->commentOn(
            new RecordIdentity(Document::linkType(), $id),
            $command->body,
            CommentOnDocumentCommand::class,
        );

        $posted = yield from $this->childResult($comment);

        return $posted->id;
    }

    private function id(int|string $reference): string
    {
        if (! $this->isReferenceInteger($reference)) {
            return $reference;
        }

        return $this->document->published($reference)->resolve()->id;
    }

    /** @phpstan-assert-if-true int $reference */
    private function isReferenceInteger(int|string $reference): bool
    {
        return is_int($reference);
    }
}
