<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;

/**
 * Replaces one file of the folder an actor works in on the server, only when nobody changed it since it was read.
 */
interface CheckoutFileWriter
{
    /**
     * Writes the text to the file in one step, so a stop halfway leaves the old or the new file.
     *
     * @param  Actor  $actor
     * @param  string  $path
     * @param  string  $seenHash  the sha256 of the text the caller read; that of an empty text for a new file
     * @param  string  $text
     *
     * @throws CheckoutFileRefused when the file changed since, its path leads out of the folder, or the actor has none
     */
    public function replace(Actor $actor, string $path, string $seenHash, string $text): void;
}
