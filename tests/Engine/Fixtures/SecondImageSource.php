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
final class SecondImageSource implements AgentImageSource
{
    /**
     * The image the source gives, when a test set one.
     */
    public static ProgramImageData|null $answer = null;

    #[Override]
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin): Option
    {
        return Option::fromValue(self::$answer);
    }

    #[Override]
    public function protectedImages(array $digests): array
    {
        return [];
    }
}
