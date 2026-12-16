<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setups in the System section of the settings: every setup the journal offers with how far the viewer came and
 * the way to start, continue or restart it, under its heading and a note.
 */
#[TypeScript]
final class SetupsData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $note
     * @param  list<ListPageItemData>  $items
     */
    public function __construct(
        public readonly string $title,
        public readonly string $note,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
    ) {}
}
