<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use App\Agents\Values\SessionWorkspace;
use App\Files\ManifestMount;
use App\Support\HelperMounts;

/**
 * One project a contained start may reach: the mount rules of its source, the workspace it is prepared as, and its
 * mount in its own folder under /projects, read-only where the start may not write there.
 */
final readonly class GrantedProject
{
    public function __construct(
        public HelperMounts $rules,
        public SessionWorkspace $workspace,
        public ManifestMount $mount,
    ) {}
}
