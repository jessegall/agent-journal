<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A domain's way to give an agent an image with commands beyond its provider's: it answers with a checked image, or
 * none when it has nothing configured for the agent.
 */
interface AgentImageSource
{
    /**
     * The checked image currently selected for the agent, or none when this source has no choice for it. A selected
     * image still waiting for a usable build may keep the session on its previous image.
     *
     * @param  Actor  $actor
     * @param  AccountProvider  $provider
     * @param  Option<DriverImageData>  $pin  the previous image of the agent's saved conversation
     * @return Option<DriverImageData>
     */
    public function imageFor(Actor $actor, AccountProvider $provider, Option $pin = new None()): Option;

    /**
     * An image of this source that a conversation ran on before it had its seal, as it is with one; none for an image
     * that is not this source's. Refused while the seal is being made.
     *
     * @param  AccountProvider  $provider
     * @param  DriverImageData  $unsealed
     * @return Option<DriverImageData>
     */
    public function sealedImageOf(AccountProvider $provider, DriverImageData $unsealed): Option;

    /**
     * Of the image digests, those this source still needs kept, such as one a saved choice or a pinned session uses.
     *
     * @param  list<string>  $digests
     * @return list<string>
     */
    public function protectedImages(array $digests): array;

    /**
     * Of the names of built images, those of images this source once made and does not have any more.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function forgottenImages(array $names): array;
}
