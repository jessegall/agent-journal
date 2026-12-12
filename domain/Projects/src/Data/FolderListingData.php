<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folders in one folder of the user's machine, or why the system bridge could not show them.
 */
#[TypeScript]
final class FolderListingData extends JournalData
{
    /**
     * @param  list<string>  $folders
     */
    public function __construct(
        public readonly string $path,
        public readonly array $folders,
        public readonly string|null $failure = null,
    ) {}
}
