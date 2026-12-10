<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use App\Deprecated\Http\Pages\ListPage\Data\PageLinkData;

/**
 * The views under the Sequences header, Sequences beside Runs, for a caller who may read every owner's runs.
 *
 * @deprecated
 */
final class SequenceViewList
{
    public const string SEQUENCES = 'sequences.index';

    public const string RUNS = 'sequences.runs';

    /**
     * @return list<PageLinkData>
     */
    public static function of(bool $canReadRuns, string $current): array
    {
        if (! $canReadRuns) {
            return [];
        }

        return [
            new PageLinkData('Sequences', route(self::SEQUENCES, absolute: false), $current === self::SEQUENCES),
            new PageLinkData('Runs', route(self::RUNS, absolute: false), $current === self::RUNS),
        ];
    }
}
