<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers\CredentialService;

use Domain\Integrations\Enums\CredentialServiceOperation;
use Domain\Integrations\Enums\CredentialServiceRefusal;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Http\Resolvers\CredentialService\CredentialAdvertisementResolver;
use Domain\Integrations\Http\Resolvers\CredentialService\CredentialRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\CredentialService\CredentialUploadPackResolver;
use Domain\Integrations\Http\Resolvers\CredentialService\EraseCredentialResolver;
use Domain\Integrations\Http\Resolvers\CredentialService\SealCredentialResolver;
use Domain\Integrations\Http\Resolvers\CredentialService\VerifyCredentialRepositoryResolver;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The credential service's one way in, reached only on its Unix socket: runs the operation the path names and answers
 * a refusal with its fixed code alone.
 */
final readonly class CredentialServiceController
{
    public function __invoke(
        CredentialServiceRequest $request,
        SealCredentialResolver $seal,
        EraseCredentialResolver $erase,
        CredentialRepositoriesResolver $repositories,
        VerifyCredentialRepositoryResolver $verifyRepository,
        CredentialAdvertisementResolver $advertisement,
        CredentialUploadPackResolver $uploadPack,
    ): Response {
        $resolver = match ($request->operation()) {
            CredentialServiceOperation::Seal => $seal,
            CredentialServiceOperation::Erase => $erase,
            CredentialServiceOperation::Repositories => $repositories,
            CredentialServiceOperation::VerifyRepository => $verifyRepository,
            CredentialServiceOperation::Advertisement => $advertisement,
            CredentialServiceOperation::UploadPack => $uploadPack,
        };

        try {
            return $resolver->resolve();
        } catch (GithubTokenRefused|CredentialUnreadable $refused) {
            $code = CredentialServiceRefusal::of($refused);

            return new JsonResponse(null, 422, [CredentialServiceRefusal::HEADER => $code->value]);
        }
    }
}
