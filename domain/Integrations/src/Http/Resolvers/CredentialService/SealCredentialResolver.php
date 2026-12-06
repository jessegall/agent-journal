<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Http\Pages\Resolver;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Support\CredentialService\GithubCredentialOperations;
use Illuminate\Http\JsonResponse;

/**
 * @extends Resolver<JsonResponse>
 */
final class SealCredentialResolver extends Resolver
{
    public function __construct(
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperations $operations,
    ) {}

    public function resolve(): JsonResponse
    {
        $sealed = $this->operations->seal($this->request->token(), $this->request->owner());

        return new JsonResponse($sealed);
    }
}
