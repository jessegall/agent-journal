<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What came of asking to play a version: a one-time code for the door's page, why it cannot play, or neither while it is made.
 */
final readonly class PlayAsk
{
    /**
     * @param  Option<string>  $ticket
     * @param  Option<string>  $reason
     */
    public function __construct(public Option $ticket = new None(), public Option $reason = new None()) {}
}
