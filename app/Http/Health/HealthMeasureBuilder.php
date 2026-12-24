<?php

declare(strict_types=1);

namespace App\Http\Health;

use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Models\HealthPoint;
use App\Http\Data\Health\HealthMeasureData;
use App\Http\Requests\HealthMeasureRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds what the Health section shows of a measure, with its line of the last hours. All lines are read at once.
 */
#[Scoped]
final class HealthMeasureBuilder
{
    /**
     * The points of every measure, by the measure.
     *
     * @var array<string, Collection<int, HealthPoint>>
     */
    private array $points {
        get => $this->points ??= $this->lines->read();
    }

    public function __construct(
        private readonly HealthLineReader $lines,
        private readonly HealthMeasureRequest $request,
    ) {}

    /**
     * The measure in the list.
     */
    public function measureOf(MeasureState $state): HealthMeasureData
    {
        $isOpen = $this->request->openMeasure()->select($state->measure())->isDefined();

        return HealthMeasureData::ofState($state, $this->lines->valuesOf($this->pointsOf($state)), $isOpen);
    }

    /**
     * The part of the journal itself in each step of the line.
     *
     * @param  MeasureState  $state
     * @return list<float|null>
     */
    public function sharesOf(MeasureState $state): array
    {
        return $this->lines->sharesOf($this->pointsOf($state));
    }

    /**
     * The points of the measure.
     *
     * @param  MeasureState  $state
     * @return Collection<int, HealthPoint>
     */
    private function pointsOf(MeasureState $state): Collection
    {
        return $this->points[$state->measure()->value] ?? new Collection();
    }
}
