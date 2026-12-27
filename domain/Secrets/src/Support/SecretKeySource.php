<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\SignIns\Contracts\SavedKeySource;
use App\Engine\SignIns\Data\SavedKeyLinkData;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * The saved secrets of a user as keys to sign in to a service with.
 */
final readonly class SecretKeySource implements SavedKeySource
{
    public function __construct(private SecretStorage $storage, private SecretTokenReader $tokens) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function picker(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'exports/SecretPicker');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkTo(string $token, string $ownerId): Option
    {
        return $this->secretOf($token, $ownerId)->map(static fn (Secret $secret): SavedKeyLinkData => (
            SavedKeyLinkData::from([
                'name' => $secret->name,
                'href' => route('secrets.show', $secret->id),
            ])
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueOf(string $token, string $ownerId): Option
    {
        return $this->secretOf($token, $ownerId)
            ->map(fn (Secret $secret): string => $secret->openWith($this->storage));
    }

    /**
     * The owner's secret the token stands for; none for a text that is no token, or has more in it.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<Secret>
     */
    private function secretOf(string $token, string $ownerId): Option
    {
        return Option::fromArraysValue($this->tokens->tokensIn($token), $token)->flatMap(
            static fn (string $reference): Option => Secret::query()
                ->forActorId($ownerId)
                ->whereKey(RecordReference::fromText($reference)->id)
                ->option(),
        );
    }
}
