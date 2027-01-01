<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * A sharedLink as it is sent out.
 */
#[Generated('resource-shapes')]
final class SharedLinkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $recordId
     * @param  string  $issuerActorId
     * @param  Option<string>  $copyId
     * @param  string  $operationId
     * @param  string  $recordType
     * @param  int  $generation
     * @param  Option<string>  $keyDigest
     * @param  Option<string>  $keyReference
     * @param  Option<string>  $passwordDigest
     * @param  bool  $neverEnds
     * @param  Option<Carbon>  $expiresAt
     * @param  string  $operationDigest
     * @param  array<array-key, mixed>  $receipt
     * @param  Carbon  $issuedAt
     * @param  Option<Carbon>  $endedAt
     * @param  Option<string>  $endReason
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $recordId,
        public readonly string $issuerActorId,
        public readonly Option $copyId,
        public readonly string $operationId,
        public readonly string $recordType,
        public readonly int $generation,
        public readonly Option $keyDigest,
        public readonly Option $keyReference,
        public readonly Option $passwordDigest,
        public readonly bool $neverEnds,
        public readonly Option $expiresAt,
        public readonly string $operationDigest,
        public readonly array $receipt,
        public readonly Carbon $issuedAt,
        public readonly Option $endedAt,
        public readonly Option $endReason,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
