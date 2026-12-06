<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Http\Pages\Resolver;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Support\CredentialService\GithubCredentialOperations;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @extends Resolver<StreamedResponse>
 */
#[Scoped]
final class CredentialUploadPackResolver extends Resolver
{
    public function __construct(
        private readonly HeldCredentialResolver $held,
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperations $operations,
    ) {}

    protected function resolveValue(): StreamedResponse
    {
        return $this->operations->uploadPack(
            $this->held->resolve(),
            $this->request->fullName(),
            $this->request->body(),
            $this->request->encoding(),
        );
    }
}
