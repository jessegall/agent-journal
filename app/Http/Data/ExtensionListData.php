<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The extensions that are installed and those whose data is kept.
 */
#[TypeScript]
final class ExtensionListData extends JournalData
{
    /**
     * @param  string  $installedTitle
     * @param  list<ExtensionRowData>  $installed
     * @param  string  $emptyText
     * @param  string  $keptTitle
     * @param  list<ExtensionRowData>  $kept
     */
    public function __construct(
        public readonly string $installedTitle,
        #[DataCollectionOf(ExtensionRowData::class)]
        public readonly array $installed,
        public readonly string $emptyText,
        public readonly string $keptTitle,
        #[DataCollectionOf(ExtensionRowData::class)]
        public readonly array $kept,
    ) {}
}
