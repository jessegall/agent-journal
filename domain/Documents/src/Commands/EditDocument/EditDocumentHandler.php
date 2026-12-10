<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\EditDocument;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\ConsumeUpload\ConsumeUploadCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\Support\ResolvesUploads;
use Domain\Documents\Commands\WriteDraftText\WriteDraftTextCommand;
use Domain\Documents\Concerns\EditsDrafts;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\BodyReplacement;
use Domain\Documents\Dtos\DetailsChange;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Support\RequestEditor;
use Generator;

#[Atomic]

/**
 * Saves one edit of the locked draft, checked against its token and version.
 */
final readonly class EditDocumentHandler extends DocumentCommandHandler
{
    use EditsDrafts;
    use InteractsWithBus;
    use ResolvesUploads;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'draft'), Scoped(new DocumentReferenceScope('documentNumber'))]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,

    ) {}

    /**
     * @return Generator<int, ConsumeUploadCommand|WriteDraftTextCommand, mixed, DraftReference>
     */
    public function handle(EditDocumentCommand $command): Generator
    {
        $change = $command->change;
        $target = $command->draft;

        $document = $this->document->resolve();

        $draft = $this->checkedDraftOf($document, $target);
        $edited = $this->edited(DraftText::of($draft), $change);

        if ($this->isSectionEdit($change) && $change->uploadId !== null) {
            yield new ConsumeUploadCommand($change->uploadId, UploadType::EditReplacement);
        }

        return yield from $this->childResult(new WriteDraftTextCommand($target, $edited));
    }

    /**
     * The draft's text with the change made.
     */
    private function edited(
        DraftText $draft,
        SectionEdit|BodyReplacement|TextReplacement|DetailsChange $change,
    ): DraftText {
        if ($this->isSectionEdit($change)) {
            $body = $this->bodyOf($change->body, $change->uploadId);

            return $draft->withSectionReplaced($change->section, $body);
        }

        if ($this->isBodyReplacement($change)) {
            return $draft->withBody(MarkdownText::workingBody($change->body));
        }

        if ($this->isTextReplacement($change)) {
            return $draft->withBody($draft->body->withTextReplaced($change->oldText, $change->newText));
        }

        return $draft->withDetails($change->title, $change->abstract);
    }

    /** @phpstan-assert-if-true SectionEdit $change */
    private function isSectionEdit(
        SectionEdit|BodyReplacement|TextReplacement|DetailsChange $change,
    ): bool {
        return $change instanceof SectionEdit;
    }

    /** @phpstan-assert-if-true BodyReplacement $change */
    private function isBodyReplacement(
        SectionEdit|BodyReplacement|TextReplacement|DetailsChange $change,
    ): bool {
        return $change instanceof BodyReplacement;
    }

    /** @phpstan-assert-if-true TextReplacement $change */
    private function isTextReplacement(
        SectionEdit|BodyReplacement|TextReplacement|DetailsChange $change,
    ): bool {
        return $change instanceof TextReplacement;
    }
}
