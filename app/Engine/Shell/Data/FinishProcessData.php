<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Optional;

/**
 * How a process ended: what it printed and the code it ended with, when its program reported one.
 */
final class FinishProcessData extends JournalData
{
    /**
     * @param  int|Optional  $exitCode
     * @param  Option<string>  $output  none when it printed nothing
     */
    public function __construct(
        public readonly int|Optional $exitCode = new Optional(),
        public readonly Option $output = new None(),
    ) {}
}
