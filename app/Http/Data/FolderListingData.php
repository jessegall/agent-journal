<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folders in one folder of the user's machine, or why the system bridge could not show them.
 */
#[TypeScript]
final class FolderListingData extends JournalData
{
    /**
     * @param  string  $path
     * @param  list<string>  $folders
     * @param  Option<string>  $failure
     */
    public function __construct(
        public readonly string $path,
        public readonly array $folders,
        public readonly Option $failure = new None(),
    ) {}
}
