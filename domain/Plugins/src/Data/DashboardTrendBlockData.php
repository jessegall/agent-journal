<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One kept number over time.
 */
#[TypeScript]
final class DashboardTrendBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Trend->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Trend;
    }

    /**
     * @param  list<DashboardPointData>  $points  the oldest day first
     * @param  Option<string>  $title
     * @param  bool  $isLessBetter
     */
    public function __construct(
        #[DataCollectionOf(DashboardPointData::class)]
        public readonly array $points,
        public readonly Option $title,
        public readonly bool $isLessBetter,
    ) {}

    /**
     * The number the block names, with each day it was kept.
     *
     * @param  array<string, mixed>  $block  as it is stored
     * @param  DashboardHistoryData  $history
     * @return self
     */
    public static function ofBlock(array $block, DashboardHistoryData $history): self
    {
        $points = [];

        foreach ($history->daysOf($block['of']) as $day => $value) {
            $points[] = [
                'day' => $day,
                'value' => $value,
            ];
        }

        return self::from([
            'points' => $points,
            'title' => Option::fromArraysValue($block, 'title'),
            'isLessBetter' => ($block['lessIsBetter'] ?? null) === true,
        ]);
    }
}
