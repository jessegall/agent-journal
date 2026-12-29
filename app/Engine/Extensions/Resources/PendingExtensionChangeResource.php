<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Updates\Enums\ExtensionChange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The install or removal of an extension that was approved last, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class PendingExtensionChangeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $targetId
     * @param  bool  $isCurrent
     * @param  ExtensionChange  $type
     * @param  CarbonImmutable  $requestedAt
     * @param  Option<CarbonImmutable>  $handedOverAt
     * @param  Option<CarbonImmutable>  $stoppedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $targetId,
        public readonly bool $isCurrent,
        public readonly ExtensionChange $type,
        public readonly CarbonImmutable $requestedAt,
        public readonly Option $handedOverAt,
        public readonly Option $stoppedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
