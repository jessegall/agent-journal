<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Requests\PanelListRequest;
use Override;
use Symfony\Component\HttpFoundation\HeaderBag;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PanelListRequest::class)]
final class PanelListRequestTest extends EngineTestCase
{
    public function test_each_header_is_read_once_however_many_items_and_groups_ask_for_it(): void
    {
        $request = new PanelListRequest();

        $request->headers = new class([
            PanelListRequest::PAGE_COUNTS => '{"open":3}',
            PanelListRequest::HELD_VERSIONS => '{"one":"digest-1.","two":"digest-2.1"}',
        ]) extends HeaderBag
        {
            public int $reads = 0;

            #[Override]
            public function get(string $key, string|null $default = null): string|null
            {
                $this->reads++;

                return parent::get($key, $default);
            }
        };

        $this->assertTrue($request->holds('one', 'digest-1'));
        $this->assertFalse($request->holds('one', 'another digest'));
        $this->assertFalse($request->holds('two', 'digest-2'));
        $this->assertFalse($request->holds('three', 'digest-3'));
        $this->assertSame([3, 1], [$request->pageCountOf('open'), $request->pageCountOf('done')]);
        $this->assertSame(2, $request->headers->reads);
    }

    public function test_a_header_that_holds_no_list_shows_the_first_page_and_builds_every_item(): void
    {
        $request = new PanelListRequest();

        $request->headers->set(PanelListRequest::PAGE_COUNTS, 'no json');
        $request->headers->set(PanelListRequest::HELD_VERSIONS, '7');

        $this->assertSame(1, $request->pageCountOf('open'));
        $this->assertFalse($request->holds('one', 'digest-1'));
    }
}
