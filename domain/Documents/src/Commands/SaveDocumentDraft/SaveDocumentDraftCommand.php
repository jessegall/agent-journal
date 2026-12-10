<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SaveDocumentDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * The editor saves a draft's title, abstract and body together, as one action.
 *
 * @extends DocumentCommand<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Update)]
final readonly class SaveDocumentDraftCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        public string $title,
        public string $abstract,
        public string $body,
    ) {}
}
