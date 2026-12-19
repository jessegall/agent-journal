<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * The folder of a project an agent works in, as other domains get it.
 */
interface ProjectCheckoutContract extends ApiRecord
{
    /**
     * Whether its agent only reads the files.
     */
    public bool $isReadOnly { get; }
}
