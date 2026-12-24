<?php

declare(strict_types=1);

namespace App\Engine\Health\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An alert on the journal's health, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class HealthAlertResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  HealthMeasure  $measure
     * @param  Carbon  $startedAt
     * @param  Option<string>  $shownAt
     * @param  Option<string>  $endedAt
     * @param  Option<string>  $ignoredUntil
     */
    public function __construct(
        public readonly string $id,
        public readonly HealthMeasure $measure,
        public readonly Carbon $startedAt,
        public readonly Option $shownAt,
        public readonly Option $endedAt,
        public readonly Option $ignoredUntil,
    ) {}
}
