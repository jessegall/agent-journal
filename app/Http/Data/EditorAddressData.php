<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which text an editor shows and where it is saved.
 */
#[TypeScript]
final class EditorAddressData extends JournalData
{
    /**
     * @param  string  $key  the record and the version that are shown
     * @param  Option<string>  $saveHref  none for a text that is only read
     */
    public function __construct(
        public readonly string $key,
        public readonly Option $saveHref,
    ) {}
}
