<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Exceptions\ActionRefused;
use SensitiveParameter;

/**
 * Seals what an imported service is signed in to with, and opens it for one request.
 */
final readonly class SignInSeal
{
    public function __construct(private SecretStorage $secrets, private LinkedKeyReader $keys) {}

    /**
     * The reference of the sealed sign-in.
     */
    public function seal(#[SensitiveParameter] SavedSignInData $signIn, string $owner): string
    {
        return $this->secrets->seal($signIn->toJson(), $owner);
    }

    /**
     * The reviewed service with its new sign-in sealed, when it brings one.
     */
    public function sealIntegration(DescribedServiceData $service, string $owner): SealedIntegration
    {
        $reference = $service->signIn->map($this->seal(?, $owner));
        $keyToken = $service->signIn->flatMap(static fn (SavedSignInData $signIn): Option => $signIn->keyToken());

        return new SealedIntegration($service, $reference, $keyToken);
    }

    /**
     * The sign-in the reference names, with the saved keys it points at filled in.
     *
     * @param  string  $reference
     * @param  string  $owner
     * @return SavedSignInData
     *
     * @throws ActionRefused when it can no longer be read, or not now
     */
    public function open(string $reference, string $owner): SavedSignInData
    {
        try {
            return $this->keys->filledIn(SavedSignInData::from($this->secrets->open($reference, $owner)));
        } catch (SecretUnreadable $failed) {
            throw ActionRefused::signedOut($failed);
        } catch (SecretServiceUnreachable $failed) {
            throw ActionRefused::unreachable($failed);
        }
    }
}
