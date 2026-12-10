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
final class VerifyCredentialRepositoryResolver extends AbstractResolver
{
    public function __construct(
        private readonly HeldCredentialResolver $held,
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperator $operations,
    ) {}

    protected function resolveValue(): JsonResponse
    {
        $repository = $this->operations->verifyRepository(
            $this->held->resolve(),
            $this->request->fullName(),
        );

        return new JsonResponse($repository);
    }
}
