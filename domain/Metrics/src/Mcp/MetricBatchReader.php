<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp;

use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Metrics\Dto\MetricBatch;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\PointCorrection;
use Domain\Metrics\Dto\PointDraft;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricNumber;
use Domain\Metrics\Support\MetricWords;

/**
 * Reads the numbers a call of the store tool sends, and checks every one of them before any is saved.
 */
#[RawData('the numbers as an agent sends them, one by one')]
final readonly class MetricBatchReader
{
    /**
     * The most numbers one call saves.
     */
    public const int POINT_LIMIT = 100;

    /**
     * What a number is sent with.
     */
    private const array POINT_FIELDS = ['value', 'at', 'labels'];

    /**
     * How far a moment may lie ahead, as clocks differ.
     */
    private const int CLOCK_MARGIN_SECONDS = 60;

    public function __construct(private MetricLabelReader $labels) {}

    /**
     * The batch of the arguments.
     */
    public function read(MetricArguments $arguments): MetricBatch
    {
        $metric = $arguments->words('metric')->getOrThrow(MetricRefused::because('metric_missing'));
        $unit = $arguments->words('unit');

        $this->assertName($metric);

        foreach ($unit as $words) {
            if (! MetricWords::isUnit($words)) {
                throw MetricRefused::because('bad_unit');
            }
        }

        $now = CarbonImmutable::now()->startOfMillisecond();
        $points = [];

        foreach ($this->sentPoints($arguments) as $index => $point) {
            $points[] = $this->pointOf($point, MetricRefused::placePrompt($index + 1), $now);
        }

        $this->assertOneValuePerPlace($points);

        return new MetricBatch($metric, $points, $arguments->words('project'), $unit, $arguments->isYes('isNew'));
    }

    /**
     * The correction of one number of the metric.
     */
    public function correction(MetricArguments $arguments, Metric $metric): PointCorrection
    {
        $left = array_filter(['points', 'unit', 'isNew'], $arguments->has(...));

        if ($left !== []) {
            throw MetricRefused::because('correction_fields', ['fields' => implode(', ', $left)]);
        }

        $point = MetricRefused::placePrompt(1);
        $now = CarbonImmutable::now()->startOfMillisecond();

        return new PointCorrection(
            $this->pointIdOf($arguments, 'replace', $metric),
            $this->versionOf($arguments),
            MetricNumber::written($arguments->value('value')->getOrElse(null))
                ->getOrThrow(MetricRefused::because('bad_value', ['place' => $point])),
            $arguments->value('at')->map(fn (mixed $words): CarbonImmutable => $this->momentOf($words, $point, $now)),
            $arguments->value('labels')->map(fn (mixed $labels): MetricLabels => $this->labels->read($labels, $point)),
        );
    }

    /**
     * The id of the point of the metric the argument names; refused when it has none such.
     */
    public function pointIdOf(MetricArguments $arguments, string $name, Metric $metric): string
    {
        $id = $arguments->words($name)->getOrThrow(MetricRefused::because('point_missing'));

        if (! $metric->hasPoint($id)) {
            throw MetricRefused::because('no_such_point', [
                'name' => $metric->name,
                'point' => $id,
            ]);
        }

        return $id;
    }

    /**
     * The version the writer read.
     */
    public function versionOf(MetricArguments $arguments): int
    {
        return $arguments->words('version')
            ->filter(ctype_digit(...))
            ->map(intval(...))
            ->getOrThrow(MetricRefused::because('version_missing'));
    }

    /**
     * Refuses a name that is no simple name; a reference passes.
     */
    private function assertName(string $metric): void
    {
        if (! str_starts_with($metric, 'metric:') && ! MetricWords::isName($metric)) {
            throw MetricRefused::because('bad_name');
        }
    }

    /**
     * The numbers as they were sent: the one at the top, or those of points.
     *
     * @param  MetricArguments  $arguments
     * @return list<mixed>
     */
    private function sentPoints(MetricArguments $arguments): array
    {
        if (! $arguments->has('points')) {
            if (! $arguments->has('value')) {
                throw MetricRefused::because('value_missing');
            }

            return [array_filter([
                'value' => $arguments->value('value')->getOrElse(null),
                'at' => $arguments->value('at')->getOrElse(null),
                'labels' => $arguments->value('labels')->getOrElse(null),
            ], static fn (mixed $value): bool => $value !== null)];
        }

        if ($arguments->has('value') || $arguments->has('at') || $arguments->has('labels')) {
            throw MetricRefused::because('value_and_points');
        }

        $points = $arguments->value('points')->getOrElse([]);

        if (! is_array($points) || ! array_is_list($points) || $points === [] || count($points) > self::POINT_LIMIT) {
            throw MetricRefused::because('bad_points');
        }

        return $points;
    }

    /**
     * One number, checked.
     *
     * @param  mixed  $point
     * @param  string  $place  how a refusal calls it
     * @param  CarbonImmutable  $now
     * @return PointDraft
     */
    private function pointOf(
        mixed $point,
        string $place,
        CarbonImmutable $now,
    ): PointDraft {
        if (! is_array($point) || array_diff(array_keys($point), self::POINT_FIELDS) !== []) {
            throw MetricRefused::because('bad_points');
        }

        $value = MetricNumber::written($point['value'] ?? null)
            ->getOrThrow(MetricRefused::because('bad_value', ['place' => $place]));

        $isEntryTime = ! isset($point['at']);
        $at = $isEntryTime ? $now : $this->momentOf($point['at'], $place, $now);

        return new PointDraft($value, $at, $isEntryTime, $this->labels->read($point['labels'] ?? [], $place));
    }

    /**
     * The moment the words write; refused for words that are none and for one in the future.
     *
     * @param  mixed  $words
     * @param  string  $place
     * @param  CarbonImmutable  $now
     * @return CarbonImmutable
     */
    private function momentOf(mixed $words, string $place, CarbonImmutable $now): CarbonImmutable
    {
        $written = is_string($words) ? $words : null;

        $at = Option::fromValue($written)
            ->flatMap(MetricMoment::written(...))
            ->getOrThrow(MetricRefused::because('bad_at', ['place' => $place]));

        if ($at->greaterThan($now->addSeconds(self::CLOCK_MARGIN_SECONDS))) {
            throw MetricRefused::because('future_at', ['place' => $place]);
        }

        return $at;
    }

    /**
     * Refuses two numbers at one place with different values.
     *
     * @param  list<PointDraft>  $points
     */
    private function assertOneValuePerPlace(array $points): void
    {
        $values = [];

        foreach ($points as $index => $draft) {
            $value = $values[$draft->place()] ??= $draft->value;

            if ($value !== $draft->value) {
                throw MetricRefused::because('same_place_in_batch', [
                    'place' => MetricRefused::placePrompt($index + 1),
                ]);
            }
        }
    }
}
