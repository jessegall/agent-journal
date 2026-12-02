<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ReplaceDocumentText;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Data\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Replaces one exact piece of a draft, which must appear exactly once.
 *
 * @extends Command<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class ReplaceDocumentTextCommand extends Command
{
    public function __construct(
        public DraftTarget $draft,
        public string $oldText,
        public string $newText,
    ) {}
}
