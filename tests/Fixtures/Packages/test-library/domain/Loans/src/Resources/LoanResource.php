<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A loan as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class LoanResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $shelfId
     * @param  Option<string>  $requesterActorId
     * @param  Option<string>  $holderActorId
     * @param  Option<string>  $leftByActorId
     * @param  string  $title
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isRequested
     * @param  int  $holderRevision
     * @param  int  $priority
     * @param  bool  $isWoken
     * @param  bool  $isNobodyNoted
     * @param  bool  $isWorkStarted
     * @param  Option<string>  $pauseReason
     * @param  Option<string>  $startRequestKey
     * @param  Option<string>  $returnedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $shelfId,
        public readonly Option $requesterActorId,
        public readonly Option $holderActorId,
        public readonly Option $leftByActorId,
        public readonly string $title,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isRequested,
        public readonly int $holderRevision,
        public readonly int $priority,
        public readonly bool $isWoken,
        public readonly bool $isNobodyNoted,
        public readonly bool $isWorkStarted,
        public readonly Option $pauseReason,
        public readonly Option $startRequestKey,
        public readonly Option $returnedAt,
    ) {}
}
