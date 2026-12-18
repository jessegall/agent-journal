<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveToolkitSelection;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Data\SaveToolkitSelectionData;
use Domain\Profiles\Resources\ToolkitSelectionResource;
use Domain\Toolkits\Contracts\CatalogueSerializedCommand;
use Override;

/**
 * Saves, drafts, discards or restores the kits a profile gives its agents.
 *
 * @extends Command<ToolkitSelectionResource>
 */
final readonly class SaveToolkitSelectionCommand extends Command implements AuthenticatedCommand, CatalogueSerializedCommand
{
    use HasAuthenticatedActor;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function lockName(): string
    {
        return self::LOCK;
    }

    public function __construct(
        public string $profileId,
        public SaveToolkitSelectionData $data,
    ) {}
}
