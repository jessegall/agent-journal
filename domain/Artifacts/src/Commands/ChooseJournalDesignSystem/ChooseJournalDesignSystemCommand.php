<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ChooseJournalDesignSystem;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\ChooseSystemData;

/**
 * Chooses the design system of the journal.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand(access: PageAccess::Owners)]
final readonly class ChooseJournalDesignSystemCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public ChooseSystemData $data,
    ) {}
}
