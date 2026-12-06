<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Http\Pages\Resolver;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Support\CredentialService\GithubCredentialOperations;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\JsonResponse;

/**
 * @extends Resolver<JsonResponse>
 */
#[Scoped]
final class SealCredentialResolver extends Resolver
{
    public function __construct(
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperations $operations,
    ) {}

    protected function resolveValue(): JsonResponse
    {
        $sealed = $this->operations->seal($this->request->token(), $this->request->owner());

        return new JsonResponse($sealed);
    }
}
