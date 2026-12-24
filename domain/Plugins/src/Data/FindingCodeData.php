<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The text of the file a finding is in, with what each line with a finding belongs to.
 */
#[TypeScript]
final class FindingCodeData extends JournalData
{
    /**
     * @param  string  $path
     * @param  Option<string>  $text  none when the copy of the files is gone
     * @param  array<int, string>  $names  by line
     */
    public function __construct(
        public readonly string $path,
        public readonly Option $text,
        public readonly array $names,
    ) {}
}
