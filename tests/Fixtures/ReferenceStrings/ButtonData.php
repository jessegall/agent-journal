<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReferenceStrings;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button that names a dialog and a menu by texts, beside a reference and an address.
 */
#[TypeScript]
final class ButtonData extends JournalData
{
    /**
     * @param  string  $dialog
     * @param  Option<string>  $contextMenu
     * @param  Option<DialogReferenceData>  $otherDialog
     * @param  string  $href
     */
    public function __construct(
        public readonly string $dialog,
        public readonly Option $contextMenu,
        public readonly Option $otherDialog,
        public readonly string $href,
    ) {}
}
