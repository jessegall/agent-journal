<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files a check did not look at for one reason: how many there are, and the first few of them.
 */
#[TypeScript]
final class PluginMissedFilesData extends JournalData
{
    /**
     * @param  Option<string>  $reason
     * @param  int  $count
     * @param  list<string>  $files
     */
    public function __construct(
        public readonly Option $reason,
        public readonly int $count,
        public readonly array $files,
    ) {}
}
