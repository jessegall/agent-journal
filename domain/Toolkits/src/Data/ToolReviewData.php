<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new tool as it is filled in now, as the server reviewed it: what is wrong with its name and with each command, the
 * line its form ends with, and whether it can be made.
 */
#[TypeScript]
final class ToolReviewData extends JournalData
{
    /**
     * @param  string  $requested  the draft it reviewed, as the form named it, to tell it from an older one
     * @param  Option<string>  $nameProblem  none while the name is fine
     * @param  list<ToolCommandReviewData>  $commands
     * @param  string  $line
     * @param  bool  $hasErrors
     * @param  bool  $isReady
     */
    public function __construct(
        public readonly string $requested,
        public readonly Option $nameProblem,
        #[DataCollectionOf(ToolCommandReviewData::class)]
        public readonly array $commands,
        public readonly string $line,
        public readonly bool $hasErrors,
        public readonly bool $isReady,
    ) {}
}
