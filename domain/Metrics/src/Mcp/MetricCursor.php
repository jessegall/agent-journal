<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp;

use App\Engine\Attributes\RawData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Metrics\Exceptions\MetricRefused;

/**
 * Where the next page starts, tied to who asks, what was asked and the state of the numbers.
 */
#[RawData('a cursor the tool wrote itself and reads back')]
final readonly class MetricCursor
{
    /**
     * The cursor that goes on after the number at the moment.
     */
    public static function written(string $query, string $mark, string $at, string $pointId): string
    {
        $fields = [
            'q' => $query,
            'm' => $mark,
            'a' => $at,
            'i' => $pointId,
        ];

        return rtrim(strtr(base64_encode((string) json_encode($fields)), '+/', '-_'), '=');
    }

    /**
     * The moment and id the cursor goes on after; none without a cursor. Refused for a cursor of another question and
     * once the numbers changed.
     *
     * @param  string  $query
     * @param  string  $mark
     * @param  Option<string>  $cursor
     * @return Option<array{string, string}>
     */
    public static function read(string $query, string $mark, Option $cursor = new None()): Option
    {
        return $cursor->map(static function (string $written) use ($query, $mark): array {
            $fields = json_decode((string) base64_decode(strtr($written, '-_', '+/'), true), true);

            if (! is_array($fields) || ($fields['q'] ?? '') !== $query || ! isset($fields['a'], $fields['i'])) {
                throw MetricRefused::because('bad_cursor');
            }

            if (($fields['m'] ?? '') !== $mark) {
                throw MetricRefused::because('cursor_changed');
            }

            return [(string) $fields['a'], (string) $fields['i']];
        });
    }
}
