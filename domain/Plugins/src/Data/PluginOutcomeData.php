<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\CheckRunState;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a check run stands, for the head of its page: its state, whether it saw all it meant to, and why it fell short.
 */
#[TypeScript]
final class PluginOutcomeData extends JournalData
{
    /**
     * @param  CheckRunState  $state
     * @param  bool  $isUnavailable
     * @param  string  $label
     * @param  bool  $isPartial  whether it left out files or rules it meant to look at
     * @param  Option<string>  $reason  none for a run that did not fail or fall short as a whole
     */
    public function __construct(
        public readonly CheckRunState $state,
        public readonly bool $isUnavailable,
        public readonly string $label,
        public readonly bool $isPartial,
        public readonly Option $reason,
    ) {}
}
