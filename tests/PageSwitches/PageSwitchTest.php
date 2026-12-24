<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Override;
use Tests\Support\Attributes\EveryPageTest;

/**
 * Every page of the journal itself, opened from the pages it shares a class with.
 */
#[EveryPageTest]
final class PageSwitchTest extends PageSwitchTestCase
{
    use MakesPageRecords;
    use OpensSecondRecords;

    /**
     * The first words of the addresses a test of their own opens, as they need another state or other records.
     */
    private const array SEPARATE_ADDRESSES = ['integrations', 'join', 'login', 'plugins', 'setup'];

    #[Override]
    protected static function opens(string $address): bool
    {
        return ! in_array(explode('/', $address)[0], self::SEPARATE_ADDRESSES, true);
    }

    public function test_every_page_of_the_journal_is_opened_by_one_of_the_tests(): void
    {
        $tests = [
            self::class,
            FirstAccountPageSwitchTest::class,
            IntegrationPageSwitchTest::class,
            PluginPageSwitchTest::class,
            SetupPageSwitchTest::class,
            SignInPageSwitchTest::class,
        ];

        foreach (array_keys(self::pagesByAddress()) as $address) {
            $opening = array_filter($tests, static fn (string $test): bool => $test::opens($address));

            $this->assertCount(1, $opening, $address);
        }
    }

    /**
     * Of the domains, only the scripts have a page with what they stored.
     */
    #[Override]
    protected function canBeShown(string $address): bool
    {
        return ! str_ends_with($address, '/store') || $address === '/settings/domains/scripts/store';
    }
}
