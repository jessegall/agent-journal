<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Integrations\IntegrationCommand;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * @extends IntegrationCommand<null>
 */
#[Authorize(IntegrationPolicy::class, AccessType::Delete)]
final readonly class CancelGithubCloneCommand extends IntegrationCommand
{
    public function __construct(public string $importId) {}
}
