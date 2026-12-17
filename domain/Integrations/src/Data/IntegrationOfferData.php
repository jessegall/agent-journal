<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * A service the journal offers, as an agent sees it: how far its own account is, where a person opens that account,
 * and the reads it may ask for.
 */
final class IntegrationOfferData extends JournalData
{
    /**
     * @param  string  $provider
     * @param  string  $name
     * @param  string  $state
     * @param  int|Optional  $account  the number of the agent's own account
     * @param  string|Optional  $accountHref  where a person opens that account
     * @param  list<string>  $reads  each read as service.list
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $name,
        public readonly string $state,
        public readonly int|Optional $account,
        public readonly string|Optional $accountHref,
        public readonly array $reads,
    ) {}
}
