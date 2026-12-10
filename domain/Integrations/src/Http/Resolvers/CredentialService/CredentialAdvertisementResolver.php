<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Http\Support\CredentialService\GithubCredentialOperator;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @extends AbstractResolver<StreamedResponse>
 */
#[Scoped]
final class CredentialAdvertisementResolver extends AbstractResolver
{
    public function __construct(
        private readonly HeldCredentialResolver $held,
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperator $operations,
    ) {}

    protected function resolveValue(): StreamedResponse
    {
        return $this->operations->advertisement($this->held->resolve(), $this->request->fullName());
    }
}
