<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Closure;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Exceptions\ActionRefused;
use Illuminate\Container\Attributes\Scoped;
use SensitiveParameter;

/**
 * Seals what an imported service is signed in to with, and opens it for one request.
 */
#[Scoped]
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
     *
     * @param  DescribedServiceData  $service
     * @param  string  $owner
     * @param  Closure(string, string): string  $seal
     * @return SealedIntegration
     */
    public function sealIntegration(DescribedServiceData $service, string $owner, Closure $seal): SealedIntegration
    {
        $signInReference = $service->signIn->map(
            static fn (SavedSignInData $new): string => $seal($new->toJson(), $owner),
        );

        $keyToken = $service->signIn->flatMap(static fn (SavedSignInData $signIn): Option => $signIn->keyToken());

        return new SealedIntegration($service, $signInReference, $keyToken);
    }

    /**
     * The sign-in the permit is for, to send to the server, with the saved keys it points at filled in.
     *
     * @param  KeyPermit  $permit
     * @param  string  $host
     * @return SavedSignInData
     *
     * @throws ActionRefused when it can no longer be read, or not now
     */
    public function open(KeyPermit $permit, string $host): SavedSignInData
    {
        return $this->keys->filledIn(SavedSignInData::from($this->textOf($permit, $host)));
    }

    /**
     * The sign-in with the one token the permit is for, as an account of GitHub keeps it.
     *
     * @param  KeyPermit  $permit
     * @param  string  $host
     * @param  string  $name  the name of the token among the parts of a sign-in
     * @return SavedSignInData
     *
     * @throws ActionRefused when it can no longer be read, or not now
     */
    public function openToken(KeyPermit $permit, string $host, string $name): SavedSignInData
    {
        $values = [$name => $this->textOf($permit, $host)];

        return SavedSignInData::from(['values' => $values]);
    }

    /**
     * What is sealed for the server.
     *
     * @param  KeyPermit  $permit
     * @param  string  $host
     * @return string
     *
     * @throws ActionRefused
     */
    private function textOf(KeyPermit $permit, string $host): string
    {
        $reference = $permit->referenceFor($host);

        try {
            return $this->secrets->open($reference, $permit->owner);
        } catch (SecretUnreadable $failed) {
            throw ActionRefused::signedOut($failed);
        } catch (SecretServiceUnreachable $failed) {
            throw ActionRefused::unreachable($failed);
        }
    }
}
