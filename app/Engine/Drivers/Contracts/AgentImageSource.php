<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A domain's way to give an agent an image with programs beyond its provider's: it answers with a checked image, or
 * none when it has nothing configured for the agent.
 */
interface AgentImageSource
{
    /**
     * The checked image the agent starts on, or none when this source has nothing for it; with a pin, the image of
     * that pin when this source still has it.
     *
     * @param  Actor  $actor
     * @param  AccountProvider  $provider
     * @param  Option<ProgramImageData>  $pin  the image the agent's session ran on
     * @return Option<ProgramImageData>
     */
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option;

    /**
     * Of the image digests, those this source still needs kept, such as one a saved choice or a pinned session uses.
     *
     * @param  list<string>  $digests
     * @return list<string>
     */
    public function protectedImages(array $digests): array;
}
