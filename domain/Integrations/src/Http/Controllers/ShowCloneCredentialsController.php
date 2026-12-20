<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\CloneCredentialsRequest;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Http\Response;

/**
 * Gives Git in a clone container the login for its one repository, while its attempt runs and only for its token.
 */
final readonly class ShowCloneCredentialsController
{
    /**
     * The username.
     */
    private const string USERNAME = 'x-access-token';

    public function __construct(private IntegrationSecretReader $credentials) {}

    /**
     * The username and password lines Git reads; not found for any other token, repository or an import that ended.
     */
    public function __invoke(CloneCredentialsRequest $request): Response
    {
        $import = RepositoryImport::query()
            ->cloningWithToken($request->tokenDigest())
            ->option()
            ->getOrCall(static fn (): never => abort(404));

        abort_unless($request->isFor($import->repository), 404);

        $account = $import->account;
        $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
        $body = 'username='.self::USERNAME."\npassword={$token}\n";

        return new Response($body, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
