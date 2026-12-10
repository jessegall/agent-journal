<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\TestHome;

/**
 * Lays out the fixtures and tests sections of every refactor tool, and moves each old tool test in.
 */
final class ToolTestSections extends TestSections
{
    // ----------[ Steps ]----------

    protected function home(): TestHome
    {
        return TestHome::tools();
    }
}
