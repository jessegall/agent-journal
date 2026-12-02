<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ReplaceDocumentBody;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Data\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Replaces the whole body of a draft.
 *
 * @extends Command<DraftReference>
 */
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class ReplaceDocumentBodyCommand extends Command
{
    public function __construct(
        public DraftTarget $draft,
        public string $body,
    ) {}
}
