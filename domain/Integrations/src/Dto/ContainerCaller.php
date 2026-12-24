<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;


/**
 * Who a request from a container comes from: the agent, and what the run or the process with the token works on.
 */
final readonly class ContainerCaller
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $subjects  such as inboxes, that of the start first; none for a process no chat shows
     */
    public function __construct(public string $actorId, public array $subjects = []) {}
}
