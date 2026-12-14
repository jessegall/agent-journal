<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor's Test tab: one test run of the script with its cases, the runs to choose from, and how to run it again.
 */
#[TypeScript]
final class ScriptTestPanelData extends JournalData
{
    /**
     * What the button that runs the test again says.
     */
    #[Computed]
    public string $repeatLabel {
        get => __('scripts.test_panel.repeat_label');
    }

    /**
     * What a test run does and does not do.
     */
    #[Computed]
    public string $note {
        get => __('scripts.test_panel.note');
    }

    /**
     * @param  string  $runId
     * @param  string  $title
     * @param  string  $line
     * @param  string  $passedLabel
     * @param  string  $failedLabel  empty when every case passed
     * @param  list<ScriptTestRunOptionData>  $runs  the newest first
     * @param  list<ScriptTestItemData>  $items
     * @param  string  $repeatHref
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly string $title,
        public readonly string $line,
        public readonly string $passedLabel,
        public readonly string $failedLabel,
        #[DataCollectionOf(ScriptTestRunOptionData::class)]
        public readonly array $runs,
        #[DataCollectionOf(ScriptTestItemData::class)]
        public readonly array $items,
        public readonly string $repeatHref,
    ) {}
}
