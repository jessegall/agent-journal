<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use Domain\Integrations\IntegrationCommand;

/**
 * @extends IntegrationCommand<null>
 *
 * @deprecated
 */
final readonly class CancelGithubCloneCommand extends IntegrationCommand
{
    public function __construct(public string $importId) {}
}
