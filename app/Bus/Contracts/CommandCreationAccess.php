<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

/**
 * Admits the calling actor to a command its profile's grants refuse, for a reason the command's owner keeps: an
 * Authorize declaration names it, and the bus and the tool list ask it before the profile's grants.
 */
interface CommandCreationAccess
{
    /**
     * @param  class-string<Command<mixed>>  $command
     */
    public function admitsPastProfile(string $command): bool;
}
