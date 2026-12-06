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
final class EraseCredentialResolver extends Resolver
{
    public function __construct(
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperations $operations,
    ) {}

    protected function resolveValue(): JsonResponse
    {
        $this->operations->erase($this->request->heldCredential());

        return new JsonResponse(null, 204);
    }
}
