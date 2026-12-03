<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SaveDocumentDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * The editor saves a draft's title, abstract and body together, as one action.
 *
 * @extends Command<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class SaveDocumentDraftCommand extends Command
{
    public function __construct(
        public DraftTarget $draft,
        public string $title,
        public string $abstract,
        public string $body,
    ) {}
}
