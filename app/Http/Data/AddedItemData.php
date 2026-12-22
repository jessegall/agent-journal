<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an action adds to a list of the page, shown there at once while the server has not answered: the list, named by
 * its key, and the words the new item shows.
 */
#[TypeScript]
final class AddedItemData extends JournalData
{
    public function __construct(
        public readonly string $list,
        public readonly string $text,
    ) {}
}
