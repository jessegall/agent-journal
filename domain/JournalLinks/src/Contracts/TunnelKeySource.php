<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;

/**
 * Keeps keys a user can open a tunnel with.
 */
interface TunnelKeySource
{
    /**
     * What a user chooses one with, inside the field of the key.
     */
    public function picker(): PageComponentData;

    /**
     * The owner's key the token stands for; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<string>
     */
    public function valueOf(string $token, string $ownerId): Option;
}
