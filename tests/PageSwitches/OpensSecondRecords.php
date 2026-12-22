<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Opens each page about a record from the same page of another record, for the tests of pages that have one.
 */
trait OpensSecondRecords
{
    /**
     * The pages with a record in their address.
     *
     * @return iterable<string, array{string}>
     */
    final public static function addressesOfRecords(): iterable
    {
        foreach (static::addresses() as $name => [$address]) {
            if (str_contains($address, '{')) {
                yield $name => [$address];
            }
        }
    }

    #[DataProvider('addressesOfRecords')]
    public function test_a_page_opened_from_that_of_another_record_is_the_page_opened_whole(string $address): void
    {
        $this->openJournal($address);

        $records = [];
        $destination = $this->addressWith($address, $records);

        $others = [];
        $shown = $this->addressWith($address, $others);

        $this->assertSameFromEach([$shown], $destination);
    }
}
