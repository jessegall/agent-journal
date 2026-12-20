<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryPublication;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryPublicationCommand;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Resources\RepositoryPublicationResource;

/**
 * Writes how far a publication came; a made repository becomes the project's remote in the same go.
 *
 * @extends RepositoryPublicationCommand<RepositoryPublicationResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class UpdateRepositoryPublicationCommand extends RepositoryPublicationCommand
{
    public function __construct(
        #[Target(RepositoryPublication::class)]
        public string $publicationId,
        public UpdateRepositoryPublicationData $data,
    ) {}
}
