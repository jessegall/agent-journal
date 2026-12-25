<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * The commit the journal runs and the digest of its files, which the journal command compares with its own.
 */
final class ClientCommitData extends JournalData
{
    /**
     * @param  Option<string>  $commit  none while the journal does not know it
     * @param  Option<string>  $digest  none once terminals take no files by themselves
     */
    public function __construct(
        public readonly Option $commit,
        public readonly Option $digest,
    ) {}
}
