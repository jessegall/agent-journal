<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\RetainedDraftAddress;

/**
 * @extends DocumentCommand<DraftReference>
 *
 * @deprecated
 */
final readonly class RecoverDraftCommand extends DocumentCommand
{
    public function __construct(public RetainedDraftAddress $draft, public int $expectedRevision) {}
}
