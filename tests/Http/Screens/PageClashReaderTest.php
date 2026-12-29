<?php

declare(strict_types=1);

namespace Tests\Http\Screens;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Pages\PageObject;
use App\Http\Screens\CardObject;
use App\Http\Screens\PageClashReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageClashReader::class)]
final class PageClashReaderTest extends EngineTestCase
{
    public function test_the_pages_of_the_journal_share_no_address_and_no_name(): void
    {
        $pages = $this->pages();

        $this->assertSame([], $this->app->make(PageClashReader::class)->clashesOf($pages));
    }

    public function test_a_page_that_is_there_twice_takes_an_address_and_a_name_twice(): void
    {
        $pages = $this->pages();

        $clashes = $this->app->make(PageClashReader::class)->clashesOf([...$pages, $pages[0]]);

        $this->assertCount(2, $clashes);
    }

    /**
     * @return list<class-string>
     */
    private function pages(): array
    {
        $pages = $this->app->make(Journal::class)->pages();

        return [
            ...$pages->implementing(PageObject::class)->names(),
            ...$pages->implementing(CardObject::class)->names(),
        ];
    }
}
