<?php

declare(strict_types=1);

namespace App\Projects\Values;

/**
 * The project folder a relay redeems an install line for: the opaque id it names the folder by, the folder's
 * canonical path, which never reaches a label or a log, the machine's label, the installation's one-time secret and
 * the filesystem identity of the opened root, which a relay of an older release does not send.
 */
final readonly class BindingFolder
{
    public function __construct(
        public string $rootId,
        public string $canonicalRoot,
        public string $machineLabel,
        public string $installationSecret,
        public string|null $rootIdentity = null,
    ) {}
}
