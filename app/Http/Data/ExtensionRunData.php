<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The install of a version: under way with its steps and Stop, or failed with why and what is back.
 */
#[TypeScript]
final class ExtensionRunData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $line
     * @param  bool  $isFailed
     * @param  Option<string>  $time  how long it is under way
     * @param  list<ExtensionStepData>  $steps
     * @param  Option<string>  $footText
     * @param  Option<PageActionData>  $stop
     * @param  Option<PageActionData>  $retry
     * @param  Option<string>  $report  plain text from outside, to copy and send
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly bool $isFailed,
        public readonly Option $time,
        #[DataCollectionOf(ExtensionStepData::class)]
        public readonly array $steps,
        public readonly Option $footText,
        public readonly Option $stop,
        public readonly Option $retry,
        public readonly Option $report,
    ) {}

    /**
     * The run that is under way, with what stops it.
     *
     * @param  string  $title
     * @param  string  $line
     * @param  Option<string>  $time
     * @param  list<ExtensionStepData>  $steps
     * @param  Option<PageActionData>  $stop
     * @return self
     */
    public static function underWay(string $title, string $line, Option $time, array $steps, Option $stop): self
    {
        return self::from([
            'title' => $title,
            'line' => $line,
            'isFailed' => false,
            'time' => $time,
            'steps' => $steps,
            'footText' => new None(),
            'stop' => $stop,
            'retry' => new None(),
            'report' => new None(),
        ]);
    }

    /**
     * The run that failed, with how to try again and what to send.
     *
     * @param  string  $title
     * @param  string  $line
     * @param  list<ExtensionStepData>  $steps
     * @param  Option<PageActionData>  $retry
     * @param  Option<string>  $report
     * @param  Option<string>  $footText
     * @return self
     */
    public static function failed(
        string $title,
        string $line,
        array $steps,
        Option $retry,
        Option $report,
        Option $footText = new None(),
    ): self {
        return self::from([
            'title' => $title,
            'line' => $line,
            'isFailed' => true,
            'time' => new None(),
            'steps' => $steps,
            'footText' => $footText,
            'stop' => new None(),
            'retry' => $retry,
            'report' => $report,
        ]);
    }
}
