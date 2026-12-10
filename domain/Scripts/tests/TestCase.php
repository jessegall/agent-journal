<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests;

use Domain\Scripts\ScriptsDomain;
use Tests\Deprecated\TestCase as JournalTestCase;

/** A test of the language with Scripts installed on its own. */
abstract class TestCase extends JournalTestCase
{
    protected static function bootedDomains(): array
    {
        return [ScriptsDomain::class];
    }
}
