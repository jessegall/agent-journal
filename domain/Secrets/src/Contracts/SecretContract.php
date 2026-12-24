<?php

declare(strict_types=1);

namespace Domain\Secrets\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * A secret as other domains get it: its name, never its value.
 */
interface SecretContract extends ApiRecord
{
    /**
     * The name its owner gave it.
     */
    public string $name { get; }
}
