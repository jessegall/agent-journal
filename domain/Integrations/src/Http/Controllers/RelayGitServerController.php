<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\GitServerRelayRequest;
use Domain\Integrations\Http\Requests\GitServerTransferRequest;
use Domain\Integrations\Http\Support\GitRelayResponder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Git in an agent's container reach a Git server a user connected through the journal.
 */
final readonly class RelayGitServerController
{
    public function __construct(private GitRelayResponder $responder) {}

    /**
     * The list of branches Git reads before a fetch or a push.
     */
    public function discover(GitServerRelayRequest $request): Response
    {
        return $this->responder->discover($request);
    }

    /**
     * What Git fetches or pushes.
     */
    public function transfer(GitServerTransferRequest $request): Response
    {
        return $this->responder->transfer($request);
    }
}
