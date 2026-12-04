<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * @extends Command<null>
 */
#[Authorize(IntegrationPolicy::class, AccessType::Delete)]
final readonly class CancelGithubCloneCommand extends Command
{
    public function __construct(public string $importId) {}
}
