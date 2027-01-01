<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\ImageAwaitsApproval;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * An image source whose answer a test sets; it answers none until one is set.
 */
final class FirstImageSource implements AgentImageSource
{
    /**
     * The image the source gives, when a test set one.
     */
    public static DriverImageData|null $offer = null;

    /**
     * Whether the source still has the image a session is pinned to, and gives it back for the pin.
     */
    public static bool $keepsPins = false;

    /**
     * The image with its seal the source gives for one without, when a test set one.
     */
    public static DriverImageData|null $sealed = null;

    /**
     * Whether the image without a seal waits for a yes.
     */
    public static bool $awaitsApproval = false;

    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option
    {
        if (self::$offer === null && self::$keepsPins) {
            return $pin;
        }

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
        if (self::$awaitsApproval) {
            throw ImageAwaitsApproval::refusal('approve');
        }

        return Option::fromValue(self::$sealed);
    }
}
