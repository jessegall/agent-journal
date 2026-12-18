<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartPushAttempt;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Integrations\Commands\RepositoryPublicationCommand;
use Domain\Integrations\Data\StartPushAttemptData;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Resources\RepositoryPublicationResource;

/**
 * Starts one more push of a publication, with the digest of its one-time token.
 *
 * @extends RepositoryPublicationCommand<RepositoryPublicationResource>
 */
final readonly class StartPushAttemptCommand extends RepositoryPublicationCommand implements InternalCommand
{
    public function __construct(
        #[Target(RepositoryPublication::class)]
        public string $publicationId,
        public StartPushAttemptData $data,
    ) {}
}
