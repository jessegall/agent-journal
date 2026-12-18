<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The fingerprint of what its owner saw would be lost with the project; none when nobody looked, as for an agent.
 */
final class DeleteProjectData extends JournalData
{
    /**
     * @param  Option<string>  $agreedDigest
     */
    public function __construct(
        public readonly Option $agreedDigest = new None(),
    ) {}
}
