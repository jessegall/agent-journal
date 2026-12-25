<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\IntegrationGitRelayRequest;
use Domain\Integrations\Http\Requests\IntegrationGitTransferRequest;
use Domain\Integrations\Http\Support\GitRelayResponder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Git in an agent's container reach GitHub through the journal.
 */
final readonly class RelayGitController
{
    public function __construct(private GitRelayResponder $responder) {}

    /**
     * The list of branches Git reads before a fetch or a push.
     */
    public function discover(IntegrationGitRelayRequest $request): Response
    {
        return $this->responder->discover($request);
    }

    /**
     * What Git fetches or pushes.
     */
    public function transfer(IntegrationGitTransferRequest $request): Response
    {
        return $this->responder->transfer($request);
    }
}
