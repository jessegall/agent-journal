<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Carbon;

/**
 * One more subject a run counts for, as it is sent out.
 */
#[Generated('resource-shapes')]
final class DriverRunSubjectResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $driverRunId
     * @param  string  $subject
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<DriverRunResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $driverRunId,
        public readonly string $subject,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $root,
    ) {}
}
