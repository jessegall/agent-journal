<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * @extends Command<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class RecoverDraftCommand extends Command
{
    public function __construct(public string $draftId, public int $expectedRevision) {}
}
