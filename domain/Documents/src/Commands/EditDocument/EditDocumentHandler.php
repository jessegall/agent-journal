<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\EditDocument;

use App\Support\MarkdownText;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\BodyReplacement;
use Domain\Documents\Dtos\DetailsChange;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Support\DraftEditor;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Support\UploadStore;

/**
 * Saves one edit of the locked draft, checked against its token and version.
 */
final readonly class EditDocumentHandler extends DocumentCommandHandler
{
    public function __construct(private DraftEditor $drafts, private UploadStore $uploads) {}

    public function handle(EditDocumentCommand $command): DraftReference
    {
        $change = $command->change;

        return $this->drafts->saveEdit($command->draft, fn (DraftText $draft) => $this->edited($draft, $change));
    }

    /**
     * The draft's text with the change made.
     */
    private function edited(
        DraftText $draft,
        SectionEdit|BodyReplacement|TextReplacement|DetailsChange $change,
    ): DraftText {
        if ($change instanceof SectionEdit) {
            $body = $this->uploads->bodyOf($change->body, $change->uploadId, UploadType::EditReplacement);

            return $draft->withSectionReplaced($change->section, $body);
        }

        if ($change instanceof BodyReplacement) {
            return $draft->withBody(MarkdownText::workingBody($change->body));
        }

        if ($change instanceof TextReplacement) {
            return $draft->withBody($draft->body->withTextReplaced($change->oldText, $change->newText));
        }

        return $draft->withDetails($change->title, $change->abstract);
    }
}
