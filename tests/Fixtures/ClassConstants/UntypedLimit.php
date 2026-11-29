<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClassConstants;

/**
 * A class with one typed constant and one written without its type.
 */
final class UntypedLimit
{
    public const int TYPED = 1;

    public const UNTYPED = 2;
}
