<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill as the page of an account offers it: what its rows are, and which of them hold this account.
 */
#[TypeScript]
final class AccountSkillData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $href
     * @param  string  $saveHref
     * @param  int  $triggerVersion
     * @param  list<array<string, mixed>>  $triggers  the rows as they are saved, sent back as they are
     * @param  list<AccountSkillRowData>  $pairings  the rows that hold this account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $href,
        public readonly string $saveHref,
        public readonly int $triggerVersion,
        #[LiteralTypeScriptType('Record<string, unknown>[]')]
        #[RawData('saved rows, which the page sends back as they came')]
        public readonly array $triggers,
        #[DataCollectionOf(AccountSkillRowData::class)]
        public readonly array $pairings,
    ) {}
}
