<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\StartRemoteSignInRequest;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\Support\ServiceDraftCache;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the browser to the sign-in page of a remote MCP server.
 */
final readonly class StartRemoteSignInController
{
    /**
     * Where the session keeps which service the browser is signing in to.
     */
    public const string DRAFT = 'integrations.remote-sign-in';

    public function __construct(
        private ServiceDraftCache $drafts,
        private RemoteSignIn $signIn,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Leaves for the server's page, to come back to the service of the draft.
     */
    public function __invoke(StartRemoteSignInRequest $request, string $draft): Response
    {
        $page = $this->signIn->pageFor($this->drafts->get($draft)->destination(), $request->givenClient());

        $request->session()->put(self::DRAFT, $draft);

        return $this->inertia->location($page);
    }
}
