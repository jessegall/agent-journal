<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStep;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the demo being opened stands now.
 */
#[TypeScript]
final class DemoLaunchData extends JournalData
{
    /**
     * @param  DemoState  $state
     * @param  DemoStep  $step
     * @param  Option<string>  $reason  why it is stopped or failed, when a reason is shown
     * @param  bool  $canWake
     */
    public function __construct(
        public readonly DemoState $state,
        public readonly DemoStep $step,
        public readonly Option $reason = new None(),
        public readonly bool $canWake = false,
    ) {}
}
