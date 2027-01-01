<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\StateTone;
use Domain\Demos\Enums\DemoState;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A demo as its page shows it.
 */
#[TypeScript]
final class DemoShowData extends JournalData
{
    /**
     * @param  DemoState  $state
     * @param  string  $stateLabel
     * @param  StateTone  $tone
     */
    public function __construct(
        public readonly DemoState $state,
        public readonly string $stateLabel,
        public readonly StateTone $tone,
    ) {}
}
