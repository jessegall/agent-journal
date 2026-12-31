<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The skills that are read first for an account, and what can be added.
 */
#[TypeScript]
final class AccountSkillsData extends JournalData
{
    /**
     * @param  string  $account  the id of the account
     * @param  list<AccountSkillData>  $skills
     * @param  list<AccountActionData>  $actions
     */
    public function __construct(
        public readonly string $account,
        #[DataCollectionOf(AccountSkillData::class)]
        public readonly array $skills,
        #[DataCollectionOf(AccountActionData::class)]
        public readonly array $actions,
    ) {}
}
