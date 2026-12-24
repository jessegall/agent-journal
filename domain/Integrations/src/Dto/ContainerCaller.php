<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Who a request from a container comes from: the agent, and what the run or the process with the token works on.
 */
final readonly class ContainerCaller
{
    /**
     * @param  string  $actorId
     * @param  Option<string>  $subject  such as the inbox; none for a process no chat shows
     */
    public function __construct(public string $actorId, public Option $subject = new None()) {}
}
