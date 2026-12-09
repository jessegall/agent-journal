<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartGithubClone;

use App\Bus\Attributes\HandledBy;
use Domain\Integrations\IntegrationCommand;

/**
 * The clone worker starts cloning a picked repository: the relay admits only the one-clone credential of this digest.
 *
 * @extends IntegrationCommand<null>
 */
#[HandledBy(StartGithubCloneHandler::class)]
final readonly class StartGithubCloneCommand extends IntegrationCommand
{
    public function __construct(public string $importId, public string $credentialDigest) {}
}
