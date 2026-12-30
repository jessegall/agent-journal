<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page action that opens a form or dialog with one field filled with the words someone typed.
 */
#[TypeScript]
final class WordsMenuActionData extends PageMenuActionData
{
    public const string TYPENAME = 'words';

    public function __construct(
        PageActionData $page,
        public readonly string $field,
    ) {
        parent::__construct($page);
    }
}
