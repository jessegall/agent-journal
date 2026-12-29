<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of extensions: the field a link is pasted in, how the last look stands, what is installed and what data is
 * kept.
 */
#[TypeScript]
final class ExtensionListData extends JournalData
{
    /**
     * @param  string  $fetchUrl
     * @param  string  $placeholder
     * @param  string  $fieldLabel
     * @param  string  $reviewLabel
     * @param  string  $againLabel
     * @param  string  $likeLabel
     * @param  list<string>  $examples
     * @param  Option<ExtensionFetchData>  $fetch
     * @param  string  $installedTitle
     * @param  list<ExtensionRowData>  $installed
     * @param  string  $emptyText
     * @param  string  $keptTitle
     * @param  list<ExtensionRowData>  $kept
     */
    public function __construct(
        public readonly string $fetchUrl,
        public readonly string $placeholder,
        public readonly string $fieldLabel,
        public readonly string $reviewLabel,
        public readonly string $againLabel,
        public readonly string $likeLabel,
        public readonly array $examples,
        public readonly Option $fetch,
        public readonly string $installedTitle,
        #[DataCollectionOf(ExtensionRowData::class)]
        public readonly array $installed,
        public readonly string $emptyText,
        public readonly string $keptTitle,
        #[DataCollectionOf(ExtensionRowData::class)]
        public readonly array $kept,
    ) {}
}
