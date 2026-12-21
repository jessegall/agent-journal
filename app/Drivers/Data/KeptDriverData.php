<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Engine\Data\JournalData;

/**
 * A driver that is held open between the turns of its agent.
 */
final class KeptDriverData extends JournalData
{
    /**
     * @param  string  $folder  the folder of its socket in the agent's shared folder
     * @param  string  $digest  of all it was started with
     * @param  string  $tokenHash  of the token its hooks and tools call with
     */
    public function __construct(
        public readonly string $folder,
        public readonly string $digest,
        public readonly string $tokenHash,
    ) {}
}
