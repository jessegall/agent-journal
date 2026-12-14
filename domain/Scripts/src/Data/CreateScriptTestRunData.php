<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Optional;

/**
 * What a test run of a script is made with: its cases, in the order they run.
 */
final class CreateScriptTestRunData extends JournalData
{
    /**
     * @param  list<ScriptTestCaseData>  $cases
     * @param  string|Optional  $text
     */
    public function __construct(
        #[Min(1), Max(50)]
        #[DataCollectionOf(ScriptTestCaseData::class)]
        public readonly array $cases,
        #[Max(20000)]
        public readonly string|Optional $text = new Optional(),
    ) {}
}
