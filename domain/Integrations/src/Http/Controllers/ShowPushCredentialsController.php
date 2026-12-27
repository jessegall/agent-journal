<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\IntegrationPublicationCredentialsRequest;
use Domain\Integrations\Http\Support\RepositoryLoginResponder;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Support\WorkAccess;
use Illuminate\Http\Response;

/**
 * Gives the Git of a push container the login of its publication's account, once it names the repository it pushes to.
 */
final readonly class ShowPushCredentialsController
{
    public function __construct(private RepositoryLoginResponder $logins, private WorkAccess $access) {}

    /**
     * The login lines Git reads; not found for a token of no pushing publication or another repository.
     */
    public function __invoke(IntegrationPublicationCredentialsRequest $request): Response
    {
        $publication = RepositoryPublication::query()
            ->pushingWithToken($request->tokenDigest())
            ->option()
            ->getOrCall(static fn (): never => abort(404));

        $host = $publication->account->repositoryHost();
        $isForRepository = $publication->repository->filter($request->isFor($host, ?))->isDefined();

        abort_unless($isForRepository, 404);

        return $this->logins->loginAt($host, $this->access->permitForPublication($publication));
    }
}
