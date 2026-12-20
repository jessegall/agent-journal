<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Throwable;

/**
 * The agents' Docker could not measure the disk of a folder or a volume.
 */
final class DiskUnreachable extends DomainRefusal
{
    /**
     * The failure for the folder or volume of that name.
     *
     * @param  string  $source
     * @param  Option<Throwable>  $failure  why Docker did not answer
     * @return self
     */
    public static function of(string $source, Option $failure = new None()): self
    {
        $message = __('core.docker.disk_unreachable', ['source' => $source]);

        return new self('docker.disk_unreachable', $message, previous: $failure);
    }
}
