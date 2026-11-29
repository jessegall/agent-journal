<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\PassIntegrationContinue;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Support\Command;

/**
 * A browser on the callback origin spends a Connect's continue code with the attempt's cookie and is sent to the
 * provider's consent. Only the integration callback entry runs it.
 *
 * @extends Command<string>
 */
#[Entry(CommandEntry::IntegrationCallback)]
final readonly class PassIntegrationContinueCommand extends Command
{
    /**
     * @param  list<AttemptCookie>  $cookies  the attempt cookies the browser sent
     */
    public function __construct(
        public string $code,
        public array $cookies,
    ) {}
}
