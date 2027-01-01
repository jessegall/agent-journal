<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * A sharedCopy as it is sent out.
 */
#[Generated('resource-shapes')]
final class SharedCopyResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $recordId
     * @param  string  $ownerActorId
     * @param  string  $recordType
     * @param  string  $sourceFingerprint
     * @param  string  $origin
     * @param  string  $door
     * @param  string  $writerRules
     * @param  int  $safetyNumber
     * @param  string  $manifestHash
     * @param  int  $bytes
     * @param  string  $digest
     * @param  Option<Carbon>  $approvedAt
     * @param  Option<Carbon>  $removeAfter
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $title
     */
    public function __construct(
        public readonly string $id,
        public readonly string $recordId,
        public readonly string $ownerActorId,
        public readonly string $recordType,
        public readonly string $sourceFingerprint,
        public readonly string $origin,
        public readonly string $door,
        public readonly string $writerRules,
        public readonly int $safetyNumber,
        public readonly string $manifestHash,
        public readonly int $bytes,
        public readonly string $digest,
        public readonly Option $approvedAt,
        public readonly Option $removeAfter,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $title,
    ) {}
}
