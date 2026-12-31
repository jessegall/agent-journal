<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one version of an extension is, shown before the yes.
 */
#[TypeScript]
final class ExtensionLookData extends JournalData
{
    /**
     * @param  ExtensionFrameData  $frame
     * @param  list<ExtensionPictureData>  $pictures  the screenshots its maker gave
     * @param  string  $previousLabel
     * @param  string  $nextLabel
     * @param  string  $doesTitle
     * @param  list<string>  $does  what each of its domains says it does
     * @param  string  $changesTitle
     * @param  list<string>  $changes  what it adds to the journal, counted
     * @param  string  $missingTitle
     * @param  list<string>  $refusals  why it does not fit
     * @param  string  $checkAgainLabel
     * @param  string  $nothingInstalled
     * @param  string  $fetchUrl  where the link is looked at again
     * @param  string  $link
     * @param  string  $warning
     * @param  string  $openLabel
     * @param  string  $copyLabel
     */
    public function __construct(
        public readonly ExtensionFrameData $frame,
        #[DataCollectionOf(ExtensionPictureData::class)]
        public readonly array $pictures,
        public readonly string $previousLabel,
        public readonly string $nextLabel,
        public readonly string $doesTitle,
        public readonly array $does,
        public readonly string $changesTitle,
        public readonly array $changes,
        public readonly string $missingTitle,
        public readonly array $refusals,
        public readonly string $checkAgainLabel,
        public readonly string $nothingInstalled,
        public readonly string $fetchUrl,
        public readonly string $link,
        public readonly string $warning,
        public readonly string $openLabel,
        public readonly string $copyLabel,
    ) {}
}
