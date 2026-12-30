<?php

declare(strict_types=1);

namespace App\Engine\Updates\Contracts;

/**
 * A value worked out from the code once when the journal is built, so no request works it out.
 */
interface BuildValue
{
    /**
     * Works out the value and keeps it with the build.
     */
    public function record(): void;
}
