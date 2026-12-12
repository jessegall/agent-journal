<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TypedClassConstants;

/**
 * Limits, typed and untyped.
 */
final class Limits
{
    public const string NAME = 'notes';

    public const int COUNT = -3;

    public const float SHARE = 0.5;

    public const bool IS_ON = true;

    public const array WORDS = ['a', 'b'];

    public const string TYPED = 'typed';

    public const SUM = 1 + 2;
}
