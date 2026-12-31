<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of the details of a version, such as its license or the names of its pages.
 */
#[TypeScript]
final class ExtensionFactData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $value
     * @param  Option<int>  $count
     * @param  Option<string>  $href
     * @param  Option<string>  $linkLabel
     * @param  list<ExtensionTextData>  $texts  each opens in place under its name
     */
    public function __construct(
        public readonly string $label,
        public readonly string $value = '',
        public readonly Option $count = new None(),
        public readonly Option $href = new None(),
        public readonly Option $linkLabel = new None(),
        #[DataCollectionOf(ExtensionTextData::class)]
        public readonly array $texts = [],
    ) {}
}
