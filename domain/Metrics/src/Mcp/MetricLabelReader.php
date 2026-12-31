<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp;

use App\Engine\Attributes\RawData;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Support\MetricWords;

/**
 * Reads the labels an agent sends.
 */
#[RawData('the labels as an agent sends them')]
final readonly class MetricLabelReader
{
    /**
     * A text that writes a whole number, which is kept as that number so 44 and "44" are one label.
     */
    private const string WHOLE_NUMBER = '/^(0|-?[1-9]\d{0,14})$/';

    /**
     * The labels, sorted; refused for anything but an object of simple words and whole numbers.
     *
     * @param  mixed  $labels
     * @param  string  $place  how a refusal calls the point
     * @return MetricLabels
     */
    public function read(
        mixed $labels,
        string $place,
    ): MetricLabels {
        if (! is_array($labels) || ($labels !== [] && array_is_list($labels)) || count($labels) > MetricLabels::LIMIT) {
            throw MetricRefused::because('bad_labels', ['place' => $place]);
        }

        $values = [];

        foreach ($labels as $name => $value) {
            $name = mb_strtolower(trim((string) $name));

            if (array_key_exists($name, $values)) {
                throw MetricRefused::because('label_twice', [
                    'place' => $place,
                    'label' => $name,
                ]);
            }

            $values[$name] = $this->valueOf($name, $value, $place);
        }

        return MetricLabels::sorted($values);
    }

    /**
     * The value of one label; refused for what is neither a whole number nor simple words, and for a bad name.
     */
    private function valueOf(string $name, mixed $value, string $place): int|string
    {
        $refusal = MetricRefused::because('bad_label', [
            'place' => $place,
            'label' => mb_substr($name, 0, 24),
        ]);

        if (! MetricWords::isLabelName($name)) {
            throw $refusal;
        }

        if (is_int($value)) {
            return $value;
        }

        if (! is_string($value)) {
            throw $refusal;
        }

        $words = trim($value);

        if (preg_match(self::WHOLE_NUMBER, $words) === 1) {
            return (int) $words;
        }

        if (! MetricWords::isLabelValue($words)) {
            throw $refusal;
        }

        return $words;
    }
}
