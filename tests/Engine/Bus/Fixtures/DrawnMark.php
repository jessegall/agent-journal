<?php

declare(strict_types=1);

namespace Tests\Engine\Bus\Fixtures;

use App\Engine\Bus\Contracts\DisplayOnly;

/**
 * A listener that only draws a mark.
 */
final class DrawnMark implements DisplayOnly
{
    /**
     * The secret.
     */
    public const string SECRET = 'a private value';
}
