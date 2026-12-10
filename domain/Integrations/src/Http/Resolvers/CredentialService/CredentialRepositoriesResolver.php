<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Http\Support\CredentialService\GithubCredentialOperator;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\JsonResponse;

/**
 * @extends AbstractResolver<JsonResponse>
 */
#[Scoped]
final class CredentialRepositoriesResolver extends AbstractResolver
{
    public function __construct(
        private readonly HeldCredentialResolver $held,
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperator $operations,
    ) {}

    protected function resolveValue(): JsonResponse
    {
        $repositories = $this->operations->repositories(
            $this->held->resolve(),
            $this->request->page(),
            $this->request->perPage(),
        );

        return new JsonResponse($repositories);
    }
}
