<?php

declare(strict_types=1);

namespace App\Engine\Storage\Contracts;

use App\Engine\Storage\Enums\StorageKind;

/**
 * Takes room with what can be made again.
 */
interface ClearableStorageSource extends StorageSource
{
    /**
     * The kind it can clear.
     */
    public function clearedKind(): StorageKind;

    /**
     * Removes the oldest first until at least the bytes are free, or nothing that can be made again is left.
     *
     * @param  int  $bytes
     * @return int  the bytes that came back
     */
    public function clearOldest(int $bytes): int;
}
