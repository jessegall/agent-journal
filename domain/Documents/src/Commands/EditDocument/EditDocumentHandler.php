<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\EditDocument;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Support\DraftEditor;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Support\UploadStore;

final readonly class EditDocumentHandler extends DocumentCommandHandler
{
    public function __construct(private DraftEditor $drafts, private UploadStore $uploads) {}

    public function handle(EditDocumentCommand $command): DraftReference
    {
        return $this->drafts->saveEdit($command->draft, fn (DraftText $draft) => $this->edited($draft, $command));
    }

    private function edited(DraftText $draft, EditDocumentCommand $command): DraftText
    {
        $body = $this->uploads->bodyOf($command->body, $command->uploadId, UploadType::EditReplacement);

        return $draft->withSectionReplaced($command->section, $body);
    }
}
