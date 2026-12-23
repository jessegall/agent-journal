<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Http;

use App\Engine\Secrets\CredentialServiceClient;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Engine\Secrets\Http\Requests\CredentialEraseRequest;
use App\Engine\Secrets\Http\Requests\CredentialOpenRequest;
use App\Engine\Secrets\Http\Requests\CredentialSealRequest;
use App\Engine\Secrets\SealedFileStorage;
use Illuminate\Http\JsonResponse;

/**
 * The credentials container's answers, reached only on its Unix socket: each operation runs on the sealed files and
 * answers a refusal as its fixed code alone.
 */
final readonly class CredentialServiceController
{
    public function __construct(private SealedFileStorage $store) {}

    /**
     * Seals the secret and answers its reference.
     */
    public function seal(CredentialSealRequest $request): JsonResponse
    {
        $reference = $this->store->seal($request->secret(), $request->owner());

        return new JsonResponse(['reference' => $reference]);
    }

    /**
     * Opens the reference for its owner and answers the secret, or refuses when it does not open.
     */
    public function open(CredentialOpenRequest $request): JsonResponse
    {
        try {
            $secret = $this->store->open($request->reference(), $request->owner());
        } catch (SecretUnreadable) {
            $refusal = [CredentialServiceClient::REFUSAL_HEADER => CredentialServiceClient::UNREADABLE];

            return new JsonResponse(null, 422, $refusal);
        }

        return new JsonResponse(['secret' => $secret]);
    }

    /**
     * Erases the reference's secret.
     */
    public function erase(CredentialEraseRequest $request): JsonResponse
    {
        $this->store->erase($request->reference());

        return new JsonResponse(null, 204);
    }
}
