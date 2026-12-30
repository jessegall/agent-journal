<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\PageSwitches\PageTestCase;
use Tests\Support\Extensions\MakesExtensionWorld;

/**
 * The base of the walks over the calls of an extension, each in an empty journal or in a full one.
 */
abstract class ExtensionTestCase extends PageTestCase
{
    use MakesExtensionWorld;

    /**
     * Whether the journal holds the records of the extension.
     */
    protected const bool IS_FULL = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->makeWorld(static::IS_FULL);
    }
}
