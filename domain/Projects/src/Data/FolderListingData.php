<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folders in one folder of the user's machine, or why the system bridge could not show them.
 */
#[TypeScript]
final class FolderListingData extends Data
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
