<?php

declare(strict_types=1);

namespace Tests\Extension;

use Override;
use Tests\PageSwitches\JudgesValueParts;
use Tests\PageSwitches\MakesPageEvents;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\MakesExtensionWorld;

/**
 * Every live value of a page of the extension is one value.
 */
#[WalkerTest]
final class ExtensionValuePartsTest extends PageTestCase
{
    use JudgesValueParts;
    use MakesExtensionWorld;
    use MakesPageEvents;

    /**
     * How many tests the events of a page are divided over.
     */
    private const int TESTS_OF_A_PAGE = 4;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function opens(string $address): bool
    {
        return isset(self::pagesByAddress()[$address]);
    }

    /**
     * @param  string  $address
     * @return int
     */
    protected static function partCountOf(string $address): int
    {
        return self::TESTS_OF_A_PAGE;
    }

    /**
     * @return list<string>
     */
    private function knownValues(): array
    {
        return [];
    }

    /**
     * @param  string  $address
     * @param  string  $name
     * @return bool
     */
    private function judgesValue(string $address, string $name): bool
    {
        return $this->declaresValue($address, $name);
    }
}
