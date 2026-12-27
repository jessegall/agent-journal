<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Contracts;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SavedKeyLinkData;

/**
 * Keeps keys a user can sign in to a service with, so a sign-in only points at one.
 */
interface SavedKeySource
{
    /**
     * What a user chooses one with, inside the field of a key.
     */
    public function picker(): PageComponentData;

    /**
     * The name and the page of the owner's key the token stands for; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<SavedKeyLinkData>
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
