<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line of an open file with a finding: the finding, its rule, what the check says of it, and whether it is among those
 * the page goes through.
 */
#[TypeScript]
final class FindingMarkData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $line
     * @param  string  $code
     * @param  string  $rule
     * @param  bool  $isListed
     * @param  bool  $isNew
     * @param  Option<string>  $text  none when the check says nothing of it
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $line,
        public readonly string $code,
        public readonly string $rule,
        public readonly bool $isListed,
        public readonly bool $isNew,
        public readonly Option $text,
    ) {}
}
