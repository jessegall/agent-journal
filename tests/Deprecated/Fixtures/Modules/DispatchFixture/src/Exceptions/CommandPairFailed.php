<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Exceptions;

use RuntimeException;

/**
 * A deal a test asks to fail, after its cards were drawn and its facts given.
 */
final class CommandPairFailed extends RuntimeException
{
    public static function afterTheSecondDispatch(): self
    {
        return new self('The deal fails after its second card, as the test asked.');
    }
}
