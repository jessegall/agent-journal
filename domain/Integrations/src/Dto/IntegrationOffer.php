<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Enums\IntegrationReadiness;
use Spatie\LaravelData\Optional;

/**
 * A service the journal offers, as an agent sees it: how far its own account is, where a user opens that account, and
 * the reads it may request.
 */
final class IntegrationOffer extends JournalDto
{
    /**
     * @param  string  $provider
     * @param  string  $name
     * @param  IntegrationReadiness  $state
     * @param  string|Optional  $account  the id of the agent's own account
     * @param  string|Optional  $accountHref  where a user opens that account
     * @param  list<string>  $reads  each read as service.list
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $name,
        public readonly IntegrationReadiness $state,
        public readonly string|Optional $account,
        public readonly string|Optional $accountHref,
        public readonly array $reads,
    ) {}
}
