<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Exceptions;

use RuntimeException;

/**
 * A deal a test asks to fail, after its cards were drawn and its facts given.
 */
final class DealFailed extends RuntimeException
{
    public static function afterTheSecondCard(): self
    {
        return new self('The deal fails after its second card, as the test asked.');
    }
}
