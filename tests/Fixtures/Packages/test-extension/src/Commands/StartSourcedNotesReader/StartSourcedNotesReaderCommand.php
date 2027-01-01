<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StartSourcedNotesReader;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Integrations\IntegrationsDomain;
use Domain\TestExtension\Data\StartNotesReaderData;

/**
 * Has the agent that works now start a child agent that may only read the connected services of its user.
 *
 * @extends Command<null>
 */
#[Atomic]
#[RequiresOptionalDomain(DelegationDomain::class)]
#[RequiresOptionalDomain(IntegrationsDomain::class)]
final readonly class StartSourcedNotesReaderCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public StartNotesReaderData $data) {}
}
