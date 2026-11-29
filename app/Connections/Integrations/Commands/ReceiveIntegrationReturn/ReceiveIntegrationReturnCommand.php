<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ReceiveIntegrationReturn;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Connections\Integrations\Values\ProviderAnswer;
use App\Support\Command;

/**
 * A provider sends the browser back to the callback origin after consent, with the attempt's state and cookie; the
 * answer is where the attempt stands. Only the integration callback entry runs it.
 *
 * @extends Command<AttemptPhase>
 */
#[Entry(CommandEntry::IntegrationCallback)]
final readonly class ReceiveIntegrationReturnCommand extends Command
{
    /**
     * @param  list<AttemptCookie>  $cookies  the attempt cookies the browser sent
     */
    public function __construct(
        public string $module,
        public string $stage,
        public ProviderAnswer $answer,
        public array $cookies,
    ) {}
}
