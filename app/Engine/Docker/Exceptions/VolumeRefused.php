<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

/**
 * A volume the journal will not use, as it is not the one it made.
 */
final class VolumeRefused extends RuntimeException
{
    /**
     * The failure for a volume of that name whose labels are not the ones its reservation gives.
     */
    public static function notMadeBy(string $name): self
    {
        return new self(__('core.docker.volume_refused.not_made_by', ['name' => $name]));
    }

    /**
     * The failure for a volume that was made and is gone.
     */
    public static function gone(string $name): self
    {
        return new self(__('core.docker.volume_refused.gone', ['name' => $name]));
    }
}
