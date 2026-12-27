<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\IntegrationImportCredentialsRequest;
use Domain\Integrations\Http\Support\RepositoryLoginResponder;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\WorkAccess;
use Illuminate\Http\Response;

/**
 * Gives Git in a clone container the login for its one repository, while its attempt runs and only for its token.
 */
final readonly class ShowCloneCredentialsController
{
    public function __construct(private RepositoryLoginResponder $logins, private WorkAccess $access) {}

    /**
     * The username and password lines Git reads; not found for any other token, repository or an import that ended.
     */
    public function __invoke(IntegrationImportCredentialsRequest $request): Response
    {
        $import = RepositoryImport::query()
            ->cloningWithToken($request->tokenDigest())
            ->option()
            ->getOrCall(static fn (): never => abort(404));

        $host = $import->account->repositoryHost();

        abort_unless($request->isFor($host, $import->repository), 404);

        return $this->logins->loginAt($host, $this->access->permitForImport($import));
    }
}
