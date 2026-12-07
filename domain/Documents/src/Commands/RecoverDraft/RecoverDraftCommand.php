<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\RetainedDraftPolicy;

/**
 * @extends DocumentCommand<DraftReference>
 */
#[HandledBy(RecoverDraftHandler::class)]
#[Authorize(RetainedDraftPolicy::class, AccessType::Edit)]
final readonly class RecoverDraftCommand extends DocumentCommand
{
    public function __construct(public string $draftId, public int $expectedRevision) {}
}
