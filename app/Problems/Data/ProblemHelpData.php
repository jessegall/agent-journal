<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Accounts\Data\EligibleAccountsData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the Ask for help picker: the agents that match, and the start choices once a new agent is chosen.
 */
#[TypeScript]
final class ProblemHelpData extends Data
{
    public function __construct(
        public readonly string $readKey,
        /** @var list<ProblemRecipientData> */
        #[DataCollectionOf(ProblemRecipientData::class)]
        public readonly array $recipients,
        /** @var list<EligibleAccountsData> */
        #[DataCollectionOf(EligibleAccountsData::class)]
        public readonly array $startAccounts,
        public readonly string|null $next,
        public readonly string|null $previous,
    ) {}
}
