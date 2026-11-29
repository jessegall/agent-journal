<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\PassIntegrationChallenge;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\BrowserHandoff;
use Carbon\CarbonImmutable;

/**
 * Spends the challenge for the owner who started the attempt.
 */
final readonly class PassIntegrationChallengeHandler implements CommandHandler
{
    public function __construct(private BrowserHandoff $handoff) {}

    public function handle(PassIntegrationChallengeCommand $command): string
    {
        $owner = $command->dispatchedBy();

        return $this->handoff->challenge($command->code, $owner->type, $owner->id, CarbonImmutable::now());
    }
}
