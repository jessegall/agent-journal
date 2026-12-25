<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line of an open file with a finding: the finding, its rule, and whether it is among those the page goes through.
 */
#[TypeScript]
final class FindingMarkData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $line,
        public readonly string $code,
        public readonly string $rule,
        public readonly bool $isListed,
        public readonly bool $isNew,
    ) {}
}
