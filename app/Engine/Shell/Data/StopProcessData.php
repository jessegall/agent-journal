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
        public readonly Option $output,
    ) {}

    /**
     * What a process printed that ended without a report; without any output it says that the stop found nothing.
     *
     * @param  Option<string>  $output
     * @return self
     */
    public static function fromUnseenEnd(Option $output = new None()): self
    {
        return self::from(['output' => $output->getOrElse(__('core.engine.shell.nothing_to_stop'))]);
    }
}
