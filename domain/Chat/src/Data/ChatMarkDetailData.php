<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One detail of a chat mark its dialog shows: a value under its label.
 */
#[TypeScript]
final class ChatMarkDetailData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
    ) {}

    /**
     * The details of a mark, in the order the mark keeps them.
     *
     * @param  array<string, string>  $details
     * @return list<self>
     */
    public static function listOf(array $details): array
    {
        $labels = array_keys($details);
        $pairs = array_map(self::pairOf(...), $labels, $details);

        $items = self::collect($pairs);

        return array_values($items);
    }

    /**
     * A detail's label and value as the keys Laravel Data reads them by.
     *
     * @param  string  $label
     * @param  string  $value
     * @return array{label: string, value: string}
     */
    private static function pairOf(string $label, string $value): array
    {
        return [
            'label' => $label,
            'value' => $value,
        ];
    }
}
