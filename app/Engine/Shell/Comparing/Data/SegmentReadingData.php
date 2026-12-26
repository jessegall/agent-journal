<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One command of a line as it was read: where it stands, what it runs and what it does.
 */
final class SegmentReadingData extends JournalData
{
    /**
     * @param  int  $start  where it starts in the line, in bytes
     * @param  int  $end
     * @param  Option<string>  $program  none when it is only known once the line runs, or when it runs none
     * @param  list<string>  $arguments  each as the program gets it, or as it was written when that is only known once it runs
     * @param  list<int>  $dynamicArguments  the places of those that are only known once it runs
     * @param  string  $join  how the command after it is joined to it
     * @param  Option<string>  $shape  the command without its values; none without a program
     * @param  SegmentEffectData  $does
     */
    public function __construct(
        public readonly int $start,
        public readonly int $end,
        public readonly Option $program,
        public readonly array $arguments,
        public readonly array $dynamicArguments,
        public readonly string $join,
        public readonly Option $shape,
        public readonly SegmentEffectData $does,
    ) {}
}
