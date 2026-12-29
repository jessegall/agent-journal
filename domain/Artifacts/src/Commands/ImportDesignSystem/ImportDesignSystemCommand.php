<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ImportDesignSystem;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Makes a design system with its first version from files whose bytes are kept already, and chooses it for the journal
 * when that is asked.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
final readonly class ImportDesignSystemCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $title
     * @param  list<StagedFile>  $files
     * @param  list<ScreenPlan>  $screens
     * @param  bool  $isDefault
     */
    public function __construct(
        public string $title,
        public array $files,
        public array $screens,
        public bool $isDefault = false,
    ) {}
}
