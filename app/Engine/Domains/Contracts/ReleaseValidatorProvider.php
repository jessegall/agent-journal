<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A domain that checks what it ships in a release.
 */
interface ReleaseValidatorProvider
{
    /**
     * The domain's checks of a release.
     *
     * @return list<class-string<ReleaseValidator>>
     */
    public function releaseValidators(): array;
}
