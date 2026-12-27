<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a domain adds to the text of a record: a component drawn over the text, and a list of the same beside the
 * record's facts under its title, with how many there are. A domain extends it with the values its components draw.
 */
#[TypeScript]
class ReaderTextPartData extends JournalData
{
    /**
     * @param  string  $title
     * @param  int  $count
     * @param  PageComponentData  $textComponent
     * @param  PageComponentData  $listComponent
     * @param  string  $actionKey  the leading action of the record that opens the list here in place of its form
     */
    public function __construct(
        public readonly string $title,
        public readonly int $count,
        public readonly PageComponentData $textComponent,
        public readonly PageComponentData $listComponent,
        public readonly string $actionKey,
    ) {}
}
