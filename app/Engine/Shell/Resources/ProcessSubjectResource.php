<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Carbon;

/**
 * One more subject a process counts for, as it is sent out.
 */
#[Generated('resource-shapes')]
final class ProcessSubjectResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $processId
     * @param  string  $subject
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProcessResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $processId,
        public readonly string $subject,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Process::class)]
        public readonly Option $root,
    ) {}
}
