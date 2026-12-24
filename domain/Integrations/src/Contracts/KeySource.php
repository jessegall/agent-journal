<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use Domain\Integrations\Data\KeyLinkData;

/**
 * Keeps keys a user can sign an integration in with, so the integration only points at one.
 */
interface KeySource
{
    /**
     * What a user chooses one with, inside the field of a key.
     */
    public function picker(): PageComponentData;

    /**
     * The name of the owner's key the token stands for; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<KeyLinkData>
     */
    public function linkTo(string $token, string $ownerId): Option;

    /**
     * The key itself, for one request; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<string>
     */
    public function valueOf(string $token, string $ownerId): Option;
}
