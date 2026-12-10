<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\TestHome;

/**
 * Lays out the fixtures and tests sections of every architecture rule, and moves each old rule test in.
 */
final class RuleTestSections extends TestSections
{
    // ----------[ Steps ]----------

    protected function home(): TestHome
    {
        return TestHome::rules();
    }
}
