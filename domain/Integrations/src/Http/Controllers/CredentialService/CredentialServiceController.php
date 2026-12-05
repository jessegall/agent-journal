<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers\CredentialService;

use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Enums\CredentialServiceOperation;
use Domain\Integrations\Enums\CredentialServiceRefusal;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Domain\Integrations\Support\CredentialService\GithubCredentialOperations;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The credential service's one way in, reached only on its Unix socket: runs the operation the path names and answers
 * a refusal with its fixed code alone.
 */
final readonly class CredentialServiceController
{
    public function __invoke(CredentialServiceRequest $request, GithubCredentialOperations $operations): Response
    {
        try {
            return $this->responseTo($request, $operations);
        } catch (GithubTokenRefused|CredentialUnreadable $refused) {
            $code = CredentialServiceRefusal::of($refused);

            return new JsonResponse(null, 422, [CredentialServiceRefusal::HEADER => $code->value]);
        }
    }

    private function responseTo(CredentialServiceRequest $request, GithubCredentialOperations $operations): Response
    {
        $held = $this->heldOf($request);

        return match ($request->operation()) {
            CredentialServiceOperation::Seal => new JsonResponse($operations->seal($request->token(), $request->owner())),
            CredentialServiceOperation::Erase => $this->erased($operations, $request),
            CredentialServiceOperation::Repositories => new JsonResponse(
                $operations->repositories($held, $request->page(), $request->perPage()),
            ),
            CredentialServiceOperation::VerifyRepository => new JsonResponse(
                $operations->verifyRepository($held, $request->fullName()),
            ),
            CredentialServiceOperation::Advertisement => $operations->advertisement($held, $request->fullName()),
            CredentialServiceOperation::UploadPack => $operations->uploadPack(
                $held,
                $request->fullName(),
                $request->body(),
                $request->encoding(),
            ),
        };
    }

    private function erased(GithubCredentialOperations $operations, CredentialServiceRequest $request): JsonResponse
    {
        $operations->erase($this->heldOf($request));

        return new JsonResponse(null, 204);
    }

    private function heldOf(CredentialServiceRequest $request): HeldCredentialData
    {
        return new HeldCredentialData($request->heldReference(), $request->heldOwner());
    }
}
