<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\EditDocument;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Support\DraftEditor;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Support\UploadStore;
use Domain\Documents\Values\DraftReference;

final readonly class EditDocumentHandler extends DocumentCommandHandler
{
    public function __construct(private DraftEditor $drafts, private UploadStore $uploads) {}

    public function handle(EditDocumentCommand $command): DraftReference
    {
        return $this->drafts->saveEdit(
            $command->draft,
            fn (DraftText $draft) => $draft->withSectionReplaced(
                $command->section,
                $this->uploads->bodyOf($command->body, $command->uploadId, UploadType::EditReplacement),
            ),
        );
    }
}
