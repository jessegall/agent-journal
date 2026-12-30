<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one version of an extension is, shown before the yes.
 */
#[TypeScript]
final class ExtensionLookData extends JournalData
{
    /**
     * @param  string  $backLabel
     * @param  string  $backHref
     * @param  list<ExtensionFactData>  $facts
     * @param  Option<string>  $readAs  who the repository is read with, when it takes an account
     * @param  Option<string>  $connectHref
     * @param  string  $connectLabel
     * @param  string  $fitsLabel
     * @param  Option<string>  $fitsText  the word for one that fits
     * @param  list<string>  $refusals  why it does not fit
     * @param  string  $addsTitle
     * @param  list<ExtensionAddsData>  $adds
     * @param  string  $textsTitle
     * @param  list<ExtensionTextData>  $texts
     * @param  string  $menuTitle
     * @param  list<ExtensionMenuPreviewData>  $menu
     * @param  string  $newLabel
     * @param  Option<string>  $menuNote
     * @param  string  $noteTitle
     * @param  string  $noteText
     * @param  string  $cancelLabel
     * @param  string  $installedLabel
     * @param  string  $copyLabel
     */
    public function __construct(
        public readonly string $backLabel,
        public readonly string $backHref,
        #[DataCollectionOf(ExtensionFactData::class)]
        public readonly array $facts,
        public readonly Option $readAs,
        public readonly Option $connectHref,
        public readonly string $connectLabel,
        public readonly string $fitsLabel,
        public readonly Option $fitsText,
        public readonly array $refusals,
        public readonly string $addsTitle,
        #[DataCollectionOf(ExtensionAddsData::class)]
        public readonly array $adds,
        public readonly string $textsTitle,
        #[DataCollectionOf(ExtensionTextData::class)]
        public readonly array $texts,
        public readonly string $menuTitle,
        #[DataCollectionOf(ExtensionMenuPreviewData::class)]
        public readonly array $menu,
        public readonly string $newLabel,
        public readonly Option $menuNote,
        public readonly string $noteTitle,
        public readonly string $noteText,
        public readonly string $cancelLabel,
        public readonly string $installedLabel,
        public readonly string $copyLabel,
    ) {}
}
