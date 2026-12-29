<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Options\Option;
use App\Engine\Texts\LineComparer;
use App\Http\Pages\Contracts\ShippedPartTexts;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A changed part of a shipped record: the user's lines beside those the journal ships now.
 */
#[TypeScript]
final class ShippedPartData extends JournalData
{
    /**
     * @param  string  $part
     * @param  string  $label
     * @param  string  $summary  the user's value on one line
     * @param  list<ShippedRunData>  $mine
     * @param  list<ShippedRunData>  $original
     * @param  bool  $hasNewVersion
     * @param  Option<PageActionData>  $take  none unless a new version of the part came
     * @param  Option<PageActionData>  $keep  none unless a new version of the part came
     */
    public function __construct(
        public readonly string $part,
        public readonly string $label,
        public readonly string $summary,
        #[DataCollectionOf(ShippedRunData::class)]
        public readonly array $mine,
        #[DataCollectionOf(ShippedRunData::class)]
        public readonly array $original,
        public readonly bool $hasNewVersion,
        public readonly Option $take,
        public readonly Option $keep,
    ) {}

    /**
     * The changed parts of the record beside what this version ships.
     *
     * @param  ShippedRecord  $record
     * @param  ShippedVersion  $version
     * @param  array<string, string>  $labels  the word for each part
     * @param  ShippedPartTexts  $texts
     * @param  ShippedCommands  $commands
     * @param  string  $recordId
     * @return list<self>
     */
    public static function changedIn(
        ShippedRecord $record,
        ShippedVersion $version,
        array $labels,
        ShippedPartTexts $texts,
        ShippedCommands $commands,
        string $recordId,
    ): array {
        $values = $record->shippedPartValues();
        $newParts = $record->partsWithNewVersion();
        $comparer = new LineComparer();
        $parts = [];

        foreach ($record->changedParts() as $part) {
            $mine = $texts->shownAs($part, $values[$part]);
            $original = $texts->shownAs($part, $version->parts[$part]);
            $compared = $comparer->compare($mine, $original);
            $isNewer = in_array($part, $newParts, true);

            $parts[] = self::from([
                'part' => $part,
                'label' => $labels[$part],
                'summary' => str_replace("\n", ', ', $mine),
                'mine' => ShippedRunData::listOf($compared->first),
                'original' => ShippedRunData::listOf($compared->second),
                'hasNewVersion' => $isNewer,
                'take' => Option::when($isNewer, static fn () => $commands->takeOf($recordId, [$part])),
                'keep' => Option::when($isNewer, static fn () => $commands->keepOf($recordId, [$part])),
            ]);
        }

        return $parts;
    }
}
