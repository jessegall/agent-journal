<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\ReaderMark;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting of a record on its line in a list: the value it has now, and the menu that is read for the others when it
 * opens.
 */
#[TypeScript]
final class PanelItemSettingData extends JournalData
{
    /**
     * @param  string  $title
     * @param  ReaderMark  $mark  how the value is drawn
     * @param  string  $label  the value it has now
     * @param  int  $level  how high that value stands, for its mark
     * @param  MenuReferenceData  $menu
     */
    public function __construct(
        public readonly string $title,
        public readonly ReaderMark $mark,
        public readonly string $label,
        public readonly int $level,
        public readonly MenuReferenceData $menu,
    ) {}
}
