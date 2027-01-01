<?php

declare(strict_types=1);

namespace App\Http\Data\Storage;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One kind of what the journal takes on the disk: its name, its size with its share, and what can be done with it.
 */
#[TypeScript]
final class StorageRowData extends JournalData
{
    /**
     * @param  string  $kind
     * @param  string  $label
     * @param  string  $size  such as "2.4 GB · 12%"
     * @param  Option<string>  $href  the page that shows what the kind holds
     * @param  Option<PageActionData>  $clear
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $label,
        public readonly string $size,
        public readonly Option $href = new None(),
        public readonly Option $clear = new None(),
    ) {}
}
