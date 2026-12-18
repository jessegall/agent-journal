<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a process printed until it was stopped, which may be nothing.
 */
final class StopProcessData extends JournalData
{
    /**
     * @param  Option<string>  $output  none when it printed nothing
     */
    public function __construct(
        public readonly Option $output = new None(),
    ) {}
}
