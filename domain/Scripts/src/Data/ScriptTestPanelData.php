<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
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
     * How many cases passed.
     */
    #[Computed]
    public string $passedLabel {
        get => __('scripts.test_panel.passed_label', ['passed' => $this->passed]);
    }

    /**
     * How many cases failed; none when every case passed.
     *
     * @var Option<string>
     */
    #[Computed]
    public Option $failedLabel {
        get => Option::when($this->failed > 0, fn (): string => __('scripts.test_panel.failed_label', [
            'failed' => $this->failed,
        ]));
    }

    /**
     * @param  string  $runId
     * @param  string  $title
     * @param  string  $line
     * @param  int  $passed
     * @param  int  $failed
     * @param  list<ScriptTestRunOptionData>  $runs  the newest first
     * @param  list<ScriptTestItemData>  $items
     * @param  string  $repeatHref
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly string $title,
        public readonly string $line,
        #[Hidden]
        public readonly int $passed,
        #[Hidden]
        public readonly int $failed,
        #[DataCollectionOf(ScriptTestRunOptionData::class)]
        public readonly array $runs,
        #[DataCollectionOf(ScriptTestItemData::class)]
        public readonly array $items,
        public readonly string $repeatHref,
    ) {}
}
