<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent was given when its session started: the exact text of the hook reply, and the instruction file it had in
 * use when it has one.
 */
#[TypeScript]
final class SessionMarkData extends JournalData
{
    /**
     * @param  Option<string>  $hook  none when the start gave the driver nothing to read
     */
    public function __construct(
        public readonly Option $hook,
    ) {}
}
