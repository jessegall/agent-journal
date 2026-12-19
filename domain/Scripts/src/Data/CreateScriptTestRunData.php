<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Optional;

/**
 * What a test run of a script is made with: its cases, in the order they run.
 */
final class CreateScriptTestRunData extends CommandData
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

    /**
     * The values, checked by their rules.
     *
     * @param  list<ScriptTestCaseData>  $cases
     * @param  string|Optional  $text
     * @return static
     */
    public static function new(array $cases, string|Optional $text = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
