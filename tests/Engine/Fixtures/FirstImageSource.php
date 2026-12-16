<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\AgentImageSource;
use App\Engine\Drivers\Data\ProgramImageData;
use Override;
use PhpOption\Option;

/**
 * An image source whose answer a test sets; it answers none until one is set.
 */
final class FirstImageSource implements AgentImageSource
{
    /**
     * The image the source gives, when a test set one.
     */
    public static ProgramImageData|null $answer = null;

    /**
     * Whether the source still has the image a session is pinned to, and gives it back for the pin.
     */
    public static bool $keepsPins = false;

    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin): Option
    {
        if ($pin->isDefined() && self::$keepsPins) {
            return $pin;
        }

        return Option::fromValue(self::$answer);
    }

    #[Override]
    public function protectedImages(array $digests): array
    {
        return [];
    }
}
