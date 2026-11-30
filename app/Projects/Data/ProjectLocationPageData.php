<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the start locations a viewer may use, and the cursor of the next page when there is one.
 */
#[TypeScript]
final class ProjectLocationPageData extends Data
{
    /**
     * @param  list<ProjectLocationData>  $locations
     */
    public function __construct(
        #[DataCollectionOf(ProjectLocationData::class)]
        public readonly array $locations,
        public readonly string|null $nextCursor,
        public readonly string $scratchFolderDescription,
    ) {}
}
