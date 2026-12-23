<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What one report says of a shell line: each time one of its segments ran, in the order in which they stopped, and last the
 * ones that still run.
 */
final class RecordShellSegmentRunsData extends CommandData
{
    /**
     * @param  list<ShellSegmentRunData>  $runs
     */
    public function __construct(
        #[DataCollectionOf(ShellSegmentRunData::class)]
        public readonly array $runs,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<ShellSegmentRunData>  $runs
     * @return static
     */
    public static function new(array $runs): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * What the JSON of a report says.
     */
    public static function ofReport(string $report): static
    {
        return self::validateAndCreate(json_decode($report, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * The id of every segment in the report.
     *
     * @return list<string>
     */
    public function segmentIds(): array
    {
        $segmentIds = array_column($this->runs, 'segment');

        return array_values(array_unique($segmentIds));
    }
}
