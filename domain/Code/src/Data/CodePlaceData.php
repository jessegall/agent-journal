<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the editor is open: its address without a file, and the one way out of it.
 */
#[TypeScript]
final class CodePlaceData extends JournalData
{
    /**
     * @param  string  $address
     * @param  string  $backLabel
     * @param  string  $backHref
     * @param  string  $quoteSource  the editor and folder a quoted line opens
     * @param  list<CodeFolderData>  $folders  the folders to choose from; empty where there is one
     */
    public function __construct(
        public readonly string $address,
        public readonly string $backLabel,
        public readonly string $backHref,
        public readonly string $quoteSource,
        #[DataCollectionOf(CodeFolderData::class)]
        public readonly array $folders = [],
    ) {}
}
