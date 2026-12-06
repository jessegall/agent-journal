<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ReplaceDocumentText;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Replaces one exact piece of a draft, which must appear exactly once.
 *
 * @extends DocumentCommand<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class ReplaceDocumentTextCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        public string $oldText,
        public string $newText,
    ) {}
}
