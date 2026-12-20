<?php

declare(strict_types=1);

namespace Tests\Engine\Bus\Fixtures;

use App\Engine\Bus\Attributes\DisplayOnly;

/**
 * A listener that only draws a mark.
 */
#[DisplayOnly]
final class DrawnMark
{
    /**
     * The secret.
     */
    public const string SECRET = 'a private value';
}
