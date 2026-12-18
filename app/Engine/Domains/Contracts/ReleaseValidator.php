<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A check of the release the journal runs from, made before an update switches to it.
 */
interface ReleaseValidator
{
    /**
     * One line per fault the release ships; none when it is whole.
     *
     * @return list<string>
     */
    public function problems(): array;
}
