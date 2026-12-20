<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\CloneCredentialsRequest;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Http\Response;

/**
 * Gives the Git of a push container the login of its publication's account, once it names the repository it pushes to.
 */
final readonly class ShowPushCredentialsController
{
    /**
     * The username GitHub takes with a token as password.
     */
    private const string USERNAME = 'x-access-token';

    public function __construct(private IntegrationSecretReader $credentials) {}

    /**
     * The login lines Git reads; not found for a token of no pushing publication or another repository.
     */
    public function __invoke(CloneCredentialsRequest $request): Response
    {
        $publication = RepositoryPublication::query()
            ->pushingWithToken($request->tokenDigest())
            ->option()
            ->getOrCall(static fn (): never => abort(404));

        $isForRepository = $publication->repository->filter($request->isFor(...))->isDefined();

        abort_unless($isForRepository, 404);

        $account = $publication->account;
        $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
        $body = 'username='.self::USERNAME."\npassword={$token}\n";

        return new Response($body, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
