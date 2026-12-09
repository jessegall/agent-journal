<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Controllers\JournalController;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageRendersByHand;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A controller renders a page only through JournalController::renderPage: it never calls Inertia's render, builds a
 * page object or returns one.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every controller file.')]
final class ControllersRenderPagesTest extends TestCase
{
    private const string HOW_TO_FIX = 'Extend JournalController and return $this->renderPage(XPage::class, ...$payload):';

    public function test_every_controller_renders_its_page_through_render_page(): void
    {
        $folders = [base_path('app/Http/Controllers'), ...DomainFileReader::domainFolders('src/Http/Controllers')];
        $renders = array_filter(ArchitectureTester::findingsInFolders(PageRendersByHand::class, $folders));
        $base = Reflector::of(JournalController::class)->fileName()->get();
        unset($renders[$base]);

        $this->assertNoResults(array_keys($renders), self::HOW_TO_FIX);
    }

    public function test_a_render_call_a_built_page_object_and_a_page_object_return_of_any_page_are_found_and_render_page_is_not(): void
    {
        $folder = base_path('tests/Fixtures/PageActions/Controllers');

        $renders = array_filter(ArchitectureTester::findingsInFolders(PageRendersByHand::class, [$folder]));

        $this->assertSame([
            "{$folder}/PageObjectController.php" => [12, 14, 19, 25],
            "{$folder}/RenderingController.php" => [17, 22],
        ], $renders);
    }
}
