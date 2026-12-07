<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Integrations\IntegrationCommand;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * @extends IntegrationCommand<null>
 */
#[HandledBy(CancelGithubCloneHandler::class)]
#[Authorize(IntegrationPolicy::class, AccessType::Delete)]
final readonly class CancelGithubCloneCommand extends IntegrationCommand
{
    public function __construct(public string $importId) {}
}
