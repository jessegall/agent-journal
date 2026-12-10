<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Integrations\Http\Support\CredentialService\GithubCredentialOperator;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\JsonResponse;

/**
 * @extends AbstractResolver<JsonResponse>
 */
#[Scoped]
final class EraseCredentialResolver extends AbstractResolver
{
    public function __construct(
        private readonly HeldCredentialResolver $held,
        private readonly GithubCredentialOperator $operations,
    ) {}

    protected function resolveValue(): JsonResponse
    {
        $this->operations->erase($this->held->resolve());

        return new JsonResponse(null, 204);
    }
}
