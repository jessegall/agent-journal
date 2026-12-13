<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog of a page that is more than a form: the name an action opens it by and the component that draws it.
 */
#[TypeScript]
final class PageDialogData extends JournalData
{
    public function __construct(public readonly string $name, public readonly PageComponentData $component) {}
}
