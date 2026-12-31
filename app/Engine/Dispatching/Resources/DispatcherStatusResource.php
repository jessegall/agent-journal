<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The state of one dispatcher, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DispatcherStatusResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $installation
     * @param  string  $key
     * @param  bool  $enabled
     * @param  int  $revision
     * @param  int  $places
     * @param  int  $personRevision
     * @param  int  $otherRevision
     * @param  int  $settledPersonRevision
     * @param  int  $settledOtherRevision
     * @param  Option<string>  $dueAt
     * @param  int  $lastOffer
     * @param  Option<int>  $outstanding
     * @param  Option<int>  $offerGeneration
     * @param  Option<string>  $expiresAt
     * @param  Option<int>  $servedRound
     * @param  int  $given
     * @param  int  $taken
     * @param  int  $failures
     * @param  Option<string>  $retryAt
     * @param  Option<string>  $lastFailure
     * @param  Option<string>  $lastSignalAt
     * @param  Option<string>  $lastTakenAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $installation,
        public readonly string $key,
        public readonly bool $enabled,
        public readonly int $revision,
        public readonly int $places,
        public readonly int $personRevision,
        public readonly int $otherRevision,
        public readonly int $settledPersonRevision,
        public readonly int $settledOtherRevision,
        public readonly Option $dueAt,
        public readonly int $lastOffer,
        public readonly Option $outstanding,
        public readonly Option $offerGeneration,
        public readonly Option $expiresAt,
        public readonly Option $servedRound,
        public readonly int $given,
        public readonly int $taken,
        public readonly int $failures,
        public readonly Option $retryAt,
        public readonly Option $lastFailure,
        public readonly Option $lastSignalAt,
        public readonly Option $lastTakenAt,
    ) {}
}
