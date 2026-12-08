<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * @extends DocumentCommand<DraftReference>
 */
#[HandledBy(RecoverDraftHandler::class)]
#[Authorize(DocumentPolicy::class, AccessType::RecoverDrafts, argument: 'draft')]
final readonly class RecoverDraftCommand extends DocumentCommand
{
    public function __construct(public RetainedDraftAddress $draft, public int $expectedRevision) {}
}
