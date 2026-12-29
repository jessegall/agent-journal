<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\SignIns\SavedKeyReader;
use Domain\Integrations\Data\LinkedKeyData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use SensitiveParameter;
use Illuminate\Container\Attributes\Scoped;

/**
 * Puts the saved keys a sign-in points at in their place.
 */
#[Scoped]
final readonly class LinkedKeyReader
{
    public function __construct(private SavedKeyReader $savedKeys) {}

    /**
     * The sign-in with every key it points at in its place, for one request.
     *
     * @param  SavedSignInData  $signIn
     * @return SavedSignInData
     *
     * @throws ActionRefused when a key is gone, or can no longer be sent
     */
    public function filledIn(#[SensitiveParameter] SavedSignInData $signIn): SavedSignInData
    {
        $values = [];

        foreach ($signIn->linkedKeys as $key) {
            $values[$key->credential] = $key->before.$this->valueOf($key);
        }

        return $signIn->filledWith($values);
    }

    /**
     * Refuses a sign-in that points at a key that is not there, or that no request can carry.
     */
    public function assertUsable(#[SensitiveParameter] SavedSignInData $signIn): void
    {
        try {
            $this->filledIn($signIn);
        } catch (ActionRefused $refused) {
            throw ServiceDraftRefused::signInIncomplete($refused);
        }
    }

    /**
     * The key itself.
     */
    private function valueOf(LinkedKeyData $key): string
    {
        return $this->savedKeys->valueOf($key->token, $key->ownerId)
            ->filter(SavedSignInData::canSend(...))
            ->getOrThrow(ActionRefused::signedOut());
    }
}
