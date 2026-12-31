<?php

declare(strict_types=1);

namespace Domain\Metrics\Charts;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Support\MetricMoment;

/**
 * A chart line that names a metric: `metric: metric:ID by update, split variant, only k=v, from X, until Y`.
 */
final class MetricChartLine extends JournalDto
{
    private const string HEAD = '/^metric:\s*metric:([0-9a-z]{26})(?:\s+by\s+([\w-]+))?(?:\s*,\s*(.*))?$/i';

    /**
     * @param  string  $line  as it was written
     * @param  string  $metricId
     * @param  Option<string>  $x  the label along the chart; none for the moment
     * @param  Option<string>  $split  the label that makes a line of each of its values
     * @param  MetricSelection  $selection
     */
    public function __construct(
        public readonly string $line,
        public readonly string $metricId,
        public readonly Option $x,
        public readonly Option $split,
        public readonly MetricSelection $selection,
    ) {}

    /**
     * What the line asks for; none for a line written some other way.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function read(string $line): Option
    {
        if (preg_match(self::HEAD, trim($line), $head) !== 1) {
            return new None();
        }

        $split = new None();
        $labels = [];
        $from = new None();
        $until = new None();

        foreach (array_filter(array_map(trim(...), explode(',', $head[3] ?? ''))) as $part) {
            [$word, $rest] = array_pad(preg_split('/\s+/', $part, 2) ?: [], 2, '');

            if ($word === 'split' && $rest !== '') {
                $split = new Some($rest);
            } elseif ($word === 'only' && str_contains($rest, '=')) {
                [$name, $value] = explode('=', $rest, 2);

                $label = preg_match('/^-?\d{1,15}$/', $value) === 1 ? (int) $value : $value;

                $labels[$name] = $label;
            } elseif ($word === 'from' && ($moment = MetricMoment::written($rest))->isDefined()) {
                $from = $moment;
            } elseif ($word === 'until' && ($moment = MetricMoment::written($rest))->isDefined()) {
                $until = $moment;
            } else {
                return new None();
            }
        }

        $along = ($head[2] ?? '') ?: null;
        $x = Option::fromValue($along);
        $selection = new MetricSelection(MetricLabels::sorted($labels), $from, $until);

        return new Some(new self($line, strtolower($head[1]), $x, $split, $selection));
    }
}
