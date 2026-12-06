<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * @extends DocumentCommand<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class RecoverDraftCommand extends DocumentCommand
{
    public function __construct(public string $draftId, public int $expectedRevision) {}
}
