<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\PassIntegrationHandoff;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Connections\Integrations\Values\ChallengeStep;
use App\Support\Command;

/**
 * A browser on the callback origin spends a Connect's handoff code and is given the attempt's cookie and the
 * address of its owner's challenge. Only the integration callback entry runs it.
 *
 * @extends Command<ChallengeStep>
 */
#[Entry(CommandEntry::IntegrationCallback)]
final readonly class PassIntegrationHandoffCommand extends Command
{
    public function __construct(public string $code) {}
}
