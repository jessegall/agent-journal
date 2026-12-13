<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog of a page that is more than a form: the name an action opens it by, the component that draws it and the
 * values that component is given beside the page's props, such as the record it shows.
 */
#[TypeScript]
final class PageDialogData extends JournalData
{
    /**
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $name,
        public readonly PageComponentData $component,
        public readonly array $values = [],
    ) {}
}
