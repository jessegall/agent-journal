<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\PageSwitches\PageSwitchTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\MakesExtensionWorld;

/**
 * Every page of the extension, opened from the others it shares a class with.
 */
#[WalkerTest]
final class ExtensionPageSwitchTest extends PageSwitchTestCase
{
    use MakesExtensionWorld;
}
