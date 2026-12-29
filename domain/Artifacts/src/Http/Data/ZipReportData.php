<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Artifacts\System\SystemIntake;
use Domain\Artifacts\System\SystemLine;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a zip of a design system holds, as the page that brings one in shows it.
 */
#[TypeScript]
final class ZipReportData extends JournalData
{
    /**
     * @param  string  $fileName
     * @param  int  $files
     * @param  string  $size
     * @param  string  $title  what it calls itself, or the name of the zip
     * @param  list<ZipLineData>  $wrong
     * @param  list<ZipLineData>  $leftOut
     * @param  list<ZipLineData>  $good
     */
    public function __construct(
        public readonly string $fileName,
        public readonly int $files,
        public readonly string $size,
        public readonly string $title,
        #[DataCollectionOf(ZipLineData::class)]
        public readonly array $wrong,
        #[DataCollectionOf(ZipLineData::class)]
        public readonly array $leftOut,
        #[DataCollectionOf(ZipLineData::class)]
        public readonly array $good,
    ) {}

    /**
     * The report of an intake of the zip with the name.
     */
    public static function ofIntake(SystemIntake $intake, string $fileName, string $size): self
    {
        $line = static fn (SystemLine $found): ZipLineData => new ZipLineData($found->title, $found->detail, $found->note);
        $title = Option::fromValue($intake->name)->isEmpty() ? pathinfo($fileName, PATHINFO_FILENAME) : $intake->name;

        return new self(
            $fileName,
            $intake->count,
            $size,
            $title,
            array_map($line, $intake->faults),
            array_map($line, $intake->leftOut),
            array_map($line, $intake->good),
        );
    }
}
