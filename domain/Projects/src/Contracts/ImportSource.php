<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;

/**
 * Where the files of an import come from, such as a repository. Each is named by the work that fills its volume.
 */
interface ImportSource
{
    /**
     * Whether the files of that work come from here.
     */
    public function holds(string $fillId): bool;

    /**
     * Brings the files into the volume and gives why that failed; none once they are there.
     *
     * @param  string  $fillId
     * @param  string  $volume
     * @return Option<string>
     */
    public function bring(string $fillId, string $volume): Option;

    /**
     * Whether the actor may have the files of work that failed brought once more.
     */
    public function canBringAgain(string $fillId, Actor $actor): bool;

    /**
     * Readies the newest files of work that failed for new work, for the actor of now.
     */
    public function renew(string $failedFillId, string $fillId): void;
}
