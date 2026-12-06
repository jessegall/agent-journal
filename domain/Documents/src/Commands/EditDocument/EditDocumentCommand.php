<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\EditDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * @extends DocumentCommand<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class EditDocumentCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        public string $section,
        public string|null $body,
        public string|null $uploadId = null,
    ) {}
}
