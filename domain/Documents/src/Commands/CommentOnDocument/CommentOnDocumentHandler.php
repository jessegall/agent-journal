<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnDocument;

use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\Document;
use Domain\Documents\Repositories\DocumentRepository;
use Domain\Documents\Support\RecordComments;
use Generator;

final readonly class CommentOnDocumentHandler extends DocumentCommandHandler
{
    public function __construct(private RecordComments $comments) {}

    public function handle(CommentOnDocumentCommand $command): Generator
    {
        $reference = RecordReference::idOrNumber($command->documentId);
        $id = $this->id($reference);

        return yield $this->comments->commentOn(
            new RecordIdentity(Document::linkType(), $id),
            $command->body,
            CommentOnDocumentCommand::class,
        );
    }

    private function id(int|string $reference): string
    {
        if (! is_int($reference)) {
            return $reference;
        }

        return DocumentRepository::published($reference)->id;
    }
}
