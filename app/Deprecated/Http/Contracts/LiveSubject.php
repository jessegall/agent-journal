<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Contracts;

/**
 * A resolver whose live prop follows one subject, such as one sign-in start: it listens to the page data it is live
 * on for that subject only, and to nothing while it follows none.
 *
 * @deprecated
 */
interface LiveSubject
{
    /**
     * The subject the live prop follows now; none while it follows nothing.
     */
    public function liveSubject(): string|null;
}
