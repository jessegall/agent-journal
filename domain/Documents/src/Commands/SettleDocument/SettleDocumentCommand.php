<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SettleDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Settles a document at the revision the settler read, with the reason it needs no more attention.
 *
 * @extends DocumentCommand<null>
 */
#[Authorize(DocumentPolicy::class, AccessType::Update)]
final readonly class SettleDocumentCommand extends DocumentCommand
{
    public function __construct(
        public int $documentNumber,
        public int $expectedRevision,
        public string $reason,
    ) {}
}
