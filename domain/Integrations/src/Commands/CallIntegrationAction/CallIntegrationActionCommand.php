<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CallIntegrationAction;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Data\CallIntegrationActionData;
use Domain\Profiles\ProfilesDomain;

/**
 * Sends an offered action or prepares it for its owner's approval.
 *
 * @extends Command<array<string, mixed>>
 */
#[Atomic]
#[InternalCommand]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class CallIntegrationActionCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CallIntegrationActionData $data) {}
}
