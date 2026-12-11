<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForwardingConstants;

/**
 * A class with one constant that only repeats another class's constant, and ones that do not.
 */
final class DemoController
{
    public const string PAGE = DemoPage::COMPONENT;

    public const string LITERAL = 'demo/Own';

    public const string SAME = self::LITERAL;

    public const string NAME = DemoPage::class;
}
