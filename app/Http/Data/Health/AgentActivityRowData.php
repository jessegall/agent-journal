<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent in the table of what agents do, with the commands it started in the last whole minute.
 */
#[TypeScript]
final class AgentActivityRowData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  Option<int>  $starts  none while it is not known
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Option $starts,
    ) {}
}
