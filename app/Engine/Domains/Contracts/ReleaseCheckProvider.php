<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A domain that checks what it ships in a release.
 */
interface ReleaseCheckProvider
{
    /**
     * The domain's checks of a release.
     *
     * @return list<class-string<ReleaseCheck>>
     */
    public function releaseChecks(): array;
}
