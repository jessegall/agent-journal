<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Settings\RequestLogEntryPage;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use App\Http\Screens\PageAddressReader;
use PHPUnit\Framework\Attributes\DataProvider;

#[EngineTest(PageAddressReader::class)]
final class PageAddressReaderTest extends EngineTestCase
{
    public function test_an_address_names_its_page_its_route_values_and_its_query(): void
    {
        $list = $this->reader()->pageAt('/settings/request-log?page=2')->get();
        $entry = $this->reader()->pageAt('/settings/request-log/01abc')->get();

        $this->assertSame(RequestLogSettingsPage::class, $list->page);
        $this->assertSame(['page' => '2'], $list->query);
        $this->assertSame([], $list->routeValues);

        $this->assertSame(RequestLogEntryPage::class, $entry->page);
        $this->assertSame(['entry' => '01abc'], $entry->routeValues);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function addressesWithoutPage(): iterable
    {
        yield 'nothing' => [''];
        yield 'no route' => ['/no-page-lives-here'];
        yield 'a route that renders no page' => ['/up'];
        yield 'a route that only takes posts' => ['/publications'];
        yield 'another site' => ['https://example.com/settings/request-log'];
        yield 'no address at all' => ["\0 not an address"];
    }

    #[DataProvider('addressesWithoutPage')]
    public function test_an_address_that_opens_no_page_gives_none(string $address): void
    {
        $this->assertTrue($this->reader()->pageAt($address)->isEmpty());
    }

    /**
     * The reader of the journal's routes.
     */
    private function reader(): PageAddressReader
    {
        return $this->app->make(PageAddressReader::class);
    }
}
