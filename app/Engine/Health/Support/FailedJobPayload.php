<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What the queue stored of a job that failed, of which only the name of its class is read.
 */
final class FailedJobPayload extends JournalDto
{
    /**
     * @param  Option<string>  $displayName  the class of the job
     */
    public function __construct(public readonly Option $displayName = new None()) {}
}
