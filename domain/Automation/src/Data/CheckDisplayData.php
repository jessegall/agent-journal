<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Automation\Enums\CheckStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A check's result and the action valid for the viewer.
 */
#[TypeScript]
final class CheckDisplayData extends JournalData
{
    /**
     * @param  Option<CheckStatus>  $status
     * @param  Option<string>  $at
     * @param  string  $label
     * @param  string  $output
     * @param  string  $reason
     * @param  Option<PageActionData>  $run
     * @param  Option<string>  $targetName  the project it runs in, or the agent it runs as
     */
    public function __construct(
        public readonly Option $status,
        public readonly Option $at,
        public readonly string $label,
        public readonly string $output,
        public readonly string $reason,
        public readonly Option $run,
        public readonly Option $targetName,
    ) {}
}
