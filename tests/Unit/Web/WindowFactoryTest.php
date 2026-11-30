<?php

declare(strict_types=1);

namespace Tests\Unit\Web;

use App\Agents\Activity\Data\ActivityPaneData;
use App\Connections\Data\ProjectPaneData;
use App\Web\Creation\Exceptions\InvalidBuilder;
use App\Web\Creation\Exceptions\MissingBuilder;
use App\Web\Creation\PageFactory;
use App\Web\Creation\WindowFactory;
use Illuminate\Http\Request;
use Tests\Fixtures\Web\Types\BookBuiltPage;
use Tests\Fixtures\Web\Types\BookPageBuilder;
use Tests\Fixtures\Web\Types\BookWindowBuilder;
use Tests\TestCase;

final class WindowFactoryTest extends TestCase
{
    public function test_a_registered_window_builds_its_exact_type(): void
    {
        $factory = new WindowFactory();
        $factory->register(ActivityPaneData::class, BookWindowBuilder::class);

        $book = $factory->create(ActivityPaneData::class, Request::create('/book'));

        $this->assertSame(ActivityPaneData::class, $book::class);
        $this->assertSame('/book', $book->fullUrl);
    }

    public function test_a_page_registration_never_supplies_a_window(): void
    {
        $pages = new PageFactory();
        $pages->register(BookBuiltPage::class, BookPageBuilder::class);
        $windows = new WindowFactory();
        $this->expectExceptionObject(MissingBuilder::forType('window', BookBuiltPage::class));

        $windows->create(BookBuiltPage::class, Request::create('/book'));
    }

    public function test_a_duplicate_window_registration_is_refused(): void
    {
        $factory = new WindowFactory();
        $factory->register(ActivityPaneData::class, BookWindowBuilder::class);
        $this->expectExceptionObject(InvalidBuilder::duplicate('window', ActivityPaneData::class));

        $factory->register(ActivityPaneData::class, BookWindowBuilder::class);
    }

    public function test_a_page_builder_cannot_be_registered_as_a_window_builder(): void
    {
        $this->expectExceptionObject(InvalidBuilder::registration('window', ActivityPaneData::class, BookPageBuilder::class));

        new WindowFactory()->register(ActivityPaneData::class, BookPageBuilder::class);
    }

    public function test_a_window_builder_cannot_return_a_different_type(): void
    {
        $factory = new WindowFactory();
        $factory->register(ProjectPaneData::class, BookWindowBuilder::class);
        $this->expectExceptionObject(
            InvalidBuilder::result(BookWindowBuilder::class, ActivityPaneData::class, ProjectPaneData::class),
        );

        $factory->create(ProjectPaneData::class, Request::create('/shelf'));
    }
}
