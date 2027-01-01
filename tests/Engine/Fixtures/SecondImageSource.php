<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * An image source whose answer a test sets; it answers none until one is set.
 */
final class SecondImageSource implements AgentImageSource
{
    /**
     * The image the source gives, when a test set one.
     */
    public static DriverImageData|null $offer = null;

    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        return Option::fromValue(self::$offer);
    }

    #[Override]
    public function protectedImages(array $digests): array
    {
        return [];
    }

    #[Override]
    public function forgottenImages(array $names): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sealedImageOf(AccountProvider $provider, DriverImageData $unsealed): Option
    {
        return new None();
    }
}
