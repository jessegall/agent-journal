<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Publishing\Dtos\PublicationRequest;

/**
 * Gives the files of one kind for an agent, such as its instructions.
 */
interface AgentFileSource
{
    /**
     * The files of this kind the agent gets.
     *
     * @param  PublicationRequest  $request
     * @return iterable<AgentFile>
     */
    public function filesFor(PublicationRequest $request): iterable;
}
