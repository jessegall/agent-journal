<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Http\Requests\GitDiscoveryRequest;
use Domain\Integrations\Http\Requests\GitTransferRequest;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use Domain\Integrations\Http\Support\GitRelayResponder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Git in an agent's container reach GitHub and the Git servers users connected through the journal.
 */
final readonly class RelayGitController
{
    public function __construct(private GitRelayResponder $responder) {}

    /**
     * The list of branches Git reads before a fetch or a push.
     */
    public function discover(GitDiscoveryRequest $request): Response
    {
        $service = self::serviceOf($request);

        return $this->responder->discover($request, $service);
    }

    /**
     * What Git fetches or pushes; refused when it is not named as Git names it.
     */
    public function transfer(GitTransferRequest $request): Response
    {
        $service = self::serviceOf($request);

        abort_unless($request->isWrittenByGit(), Response::HTTP_UNSUPPORTED_MEDIA_TYPE);

        return $this->responder->transfer($request, $service);
    }

    /**
     * Whether Git wants to fetch or to push; not found for anything else.
     */
    private static function serviceOf(RelayGitRequest $request): GitService
    {
        return $request->service()->getOrCall(static fn (): never => abort(404));
    }
}
