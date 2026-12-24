<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Records\Enums\AudienceType;
use Illuminate\Support\Carbon;

/**
 * A share as it is sent out: the record, with whom it is shared and who shared it.
 */
#[Generated('resource-shapes')]
final class RecordShareResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $recordId,
        public readonly string $audienceId,
        public readonly string $recordType,
        public readonly AudienceType $audienceType,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
