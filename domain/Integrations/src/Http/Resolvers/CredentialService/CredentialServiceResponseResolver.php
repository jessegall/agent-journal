<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use Domain\Integrations\Enums\CredentialServiceOperation;
use Domain\Integrations\Enums\CredentialServiceRefusal;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The credential service's answer: the response of the operation the path names, or a refusal as its fixed code alone.
 *
 * @extends AbstractResolver<Response>
 */
#[Scoped]
final class CredentialServiceResponseResolver extends AbstractResolver
{
    public function __construct(
        private readonly CredentialServiceRequest $request,
        private readonly SealCredentialResolver $seal,
        private readonly EraseCredentialResolver $erase,
        private readonly CredentialRepositoriesResolver $repositories,
        private readonly VerifyCredentialRepositoryResolver $verifyRepository,
        private readonly CredentialAdvertisementResolver $advertisement,
        private readonly CredentialUploadPackResolver $uploadPack,
    ) {}

    protected function resolveValue(): Response
    {
        try {
            return $this->operationResolver()->resolve();
        } catch (GithubTokenRefused|CredentialUnreadable $refused) {
            $code = CredentialServiceRefusal::of($refused);

            return new JsonResponse(null, 422, [CredentialServiceRefusal::HEADER => $code->value]);
        }
    }

    /**
     * @return Resolver<Response>
     */
    private function operationResolver(): Resolver
    {
        return match ($this->request->operation()) {
            CredentialServiceOperation::Seal => $this->seal,
            CredentialServiceOperation::Erase => $this->erase,
            CredentialServiceOperation::Repositories => $this->repositories,
            CredentialServiceOperation::VerifyRepository => $this->verifyRepository,
            CredentialServiceOperation::Advertisement => $this->advertisement,
            CredentialServiceOperation::UploadPack => $this->uploadPack,
        };
    }
}
