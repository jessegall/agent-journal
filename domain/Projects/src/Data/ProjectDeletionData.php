<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\DeletionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a delete dialog of a project shows: what would be lost, or that the files are still being read.
 */
#[TypeScript]
final class ProjectDeletionData extends JournalData
{
    /**
     * @param  Option<DeletionData>  $deletion  none while the files were not read
     * @param  string  $title
     * @param  string  $notice  what stands in place of the deletion
     */
    public function __construct(
        public readonly Option $deletion,
        public readonly string $title,
        public readonly string $notice,
    ) {}
}
