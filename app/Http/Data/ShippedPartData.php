<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Dto\ShippedVersion;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A changed part of a shipped record: the user's text beside the one the journal ships now.
 */
#[TypeScript]
final class ShippedPartData extends JournalData
{
    public function __construct(
        public readonly string $part,
        public readonly string $label,
        public readonly string $mine,
        public readonly string $original,
        public readonly bool $hasNewVersion,
    ) {}

    /**
     * The changed parts of the record beside what this version ships.
     *
     * @param  ShippedRecord  $record
     * @param  ShippedVersion  $version
     * @param  array<string, string>  $labels  the word for each part
     * @return list<self>
     */
    public static function changedIn(ShippedRecord $record, ShippedVersion $version, array $labels): array
    {
        $values = $record->shippedPartValues();
        $newParts = $record->partsWithNewVersion();
        $parts = [];

        foreach ($record->changedParts() as $part) {
            $parts[] = self::from([
                'part' => $part,
                'label' => $labels[$part],
                'mine' => $values[$part],
                'original' => $version->parts[$part],
                'hasNewVersion' => in_array($part, $newParts, true),
            ]);
        }

        return $parts;
    }
}
