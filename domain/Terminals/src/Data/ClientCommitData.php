<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The commit the journal runs, which the journal command compares with its own.
 */
final class ClientCommitData extends JournalData
{
    /**
     * @param  Option<string>  $commit  none while the journal does not know it
     */
    public function __construct(
        public readonly Option $commit = new None(),
    ) {}
}
