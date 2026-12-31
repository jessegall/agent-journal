<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Dto\LeftOutAction;
use Spatie\LaravelData\Optional;

/**
 * What an agent reads about a proposal it made, and passes on to its user.
 */
final class ProposalReceiptData extends JournalData
{
    /**
     * @param  string  $proposal
     * @param  string  $state
     * @param  string  $link
     * @param  string  $address
     * @param  string|Optional  $signIn
     * @param  bool|Optional  $needsKey
     * @param  list<array<string, mixed>>|Optional  $actions
     * @param  list<LeftOutAction>|Optional  $leftOut
     * @param  string|Optional  $note
     */
    public function __construct(
        public readonly string $proposal,
        public readonly string $state,
        public readonly string $link,
        public readonly string $address,
        public readonly string|Optional $signIn = new Optional(),
        public readonly bool|Optional $needsKey = new Optional(),
        public readonly array|Optional $actions = new Optional(),
        public readonly array|Optional $leftOut = new Optional(),
        public readonly string|Optional $note = new Optional(),
    ) {}
}
