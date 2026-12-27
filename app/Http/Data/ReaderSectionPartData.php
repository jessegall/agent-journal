<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A section a domain adds right below the first text of a record, drawn by a component of its own. A domain extends it
 * with the values that component draws.
 */
#[TypeScript]
class ReaderSectionPartData extends JournalData
{
    /**
     * @param  PageComponentData  $component
     * @param  Option<string>  $link  what the line under the title says of it, which leads to it; none while it is empty
     * @param  string  $actionKey  the leading action of the record that leads to the section in place of its form
     */
    public function __construct(
        public readonly PageComponentData $component,
        public readonly Option $link,
        public readonly string $actionKey,
    ) {}
}
