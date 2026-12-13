<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * The agents' Docker could not measure the disk of a folder or a volume.
 */
final class DiskUnreachable extends DomainRefusal
{
    /**
     * The failure for the folder or volume of that name.
     */
    public static function of(string $source): self
    {
        return new self('docker.disk_unreachable', __('core.docker.disk_unreachable', ['source' => $source]));
    }
}
