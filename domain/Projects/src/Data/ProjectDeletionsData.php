<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with a project and with each of its copies that can be deleted.
 */
#[TypeScript]
final class ProjectDeletionsData extends JournalData
{
    /**
     * @param  list<DeletionData>  $deletions
     */
    public function __construct(
        #[DataCollectionOf(DeletionData::class)]
        public readonly array $deletions,
    ) {}
}
