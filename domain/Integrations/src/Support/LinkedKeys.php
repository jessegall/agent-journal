<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use Domain\Integrations\Contracts\KeySource;
use Domain\Integrations\Data\KeyLinkData;
use Domain\Integrations\Data\LinkedKeyData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use SensitiveParameter;

/**
 * Finds the saved keys that sign-ins point at, wherever the journal keeps them.
 */
final readonly class LinkedKeys
{
    public function __construct(private Journal $journal) {}

    /**
     * What a user chooses a saved key with; none while nothing in the journal keeps them.
     *
     * @return Option<PageComponentData>
     */
    public function picker(): Option
    {
        return Option::fromValue(array_first($this->sources()))
            ->map(static fn (KeySource $source): PageComponentData => $source->picker());
    }

    /**
     * The name and the page of the owner's key; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<KeyLinkData>
     */
    public function linkTo(string $token, string $ownerId): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->linkTo($token, $ownerId) as $link) {
                return Option::fromValue($link);
            }
        }

        return new None();
    }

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
            $values[$key->part] = $key->before.$this->valueOf($key);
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
        foreach ($this->sources() as $source) {
            foreach ($source->valueOf($key->token, $key->ownerId)->filter(SavedSignInData::canSend(...)) as $value) {
                return $value;
            }
        }

        throw ActionRefused::signedOut();
    }

    /**
     * Everything that keeps keys.
     *
     * @return list<KeySource>
     */
    private function sources(): array
    {
        return array_values($this->journal->extensions()->implementing(KeySource::class)->make());
    }
}
