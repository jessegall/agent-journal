<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StartNotesReader;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Delegation\DelegationDomain;
use Domain\TestExtension\Data\StartNotesReaderData;

/**
 * Has the agent that works now start a child agent, which answers a question from the newest notes.
 *
 * @extends Command<null>
 */
#[Atomic]
#[RequiresOptionalDomain(DelegationDomain::class)]
final readonly class StartNotesReaderCommand extends Command
{
    public function __construct(public StartNotesReaderData $data) {}
}
