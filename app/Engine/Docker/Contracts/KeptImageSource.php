<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

/**
 * A part that names fetched images it still needs, which are never cleared away for standing unused.
 */
interface KeptImageSource
{
    /**
     * The images it needs, each by a name with its digest, such as node:24@sha256:abc.
     *
     * @return list<string>
     */
    public function keptImages(): array;
}
