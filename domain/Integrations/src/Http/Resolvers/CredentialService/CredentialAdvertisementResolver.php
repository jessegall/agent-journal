<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Http\Pages\Resolver;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Support\CredentialService\GithubCredentialOperations;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @extends Resolver<StreamedResponse>
 */
final class CredentialAdvertisementResolver extends Resolver
{
    public function __construct(
        private readonly CredentialServiceRequest $request,
        private readonly GithubCredentialOperations $operations,
    ) {}

    public function resolve(): StreamedResponse
    {
        return $this->operations->advertisement($this->request->heldCredential(), $this->request->fullName());
    }
}
