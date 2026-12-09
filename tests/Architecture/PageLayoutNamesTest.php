<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Pages\PageObject;
use App\Support\Reflection\Reflector;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\DeclaredClassScan;
use Tests\Fixtures\PageLayoutNames\DemoBasePage;
use Tests\Fixtures\PageLayoutNames\MisplacedPageLayout;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every abstract page object is a layout: its name ends in Layout and it lives in a Layouts folder (app/Http/Layouts, a
 * domain's src/Http/Layouts); only the root PageObject does not.
 */
final class PageLayoutNamesTest extends TestCase
{
    public function test_an_abstract_page_object_not_named_or_placed_as_a_layout_is_found(): void
    {
        $this->assertSame(
            [
                $this->misplacedFault(DemoBasePage::class),
                $this->misnamedFault(DemoBasePage::class),
                $this->misplacedFault(MisplacedPageLayout::class),
            ],
            $this->faults([dirname(__DIR__).'/Fixtures/PageLayoutNames']),
        );
    }

    public function test_every_abstract_page_object_is_a_named_and_placed_layout(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertSame(
            [],
            $this->faults([$root.'/app', ...(DomainFileReader::pathsMatching($root.'/domain/*/src'))]),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faults(array $folders): array
    {
        $pages = array_filter(array_keys(DeclaredClassScan::in($folders)), $this->isAbstractPage(...));
        $faults = [];

        foreach ($pages as $page) {
            $faults[] = str_ends_with($page, 'Layout') ? null : $this->misnamedFault($page);
            $faults[] = str_contains($page, '\\Layouts\\') ? null : $this->misplacedFault($page);
        }

        $faults = array_values(array_filter($faults));
        sort($faults);

        return $faults;
    }

    private function isAbstractPage(string $class): bool
    {
        if (! Reflector::isExistingClass($class)) {
            return false;
        }

        $reflection = Reflector::of($class);

        return $reflection->isAbstract() && $reflection->isSubclassOf(PageObject::class);
    }

    private function misnamedFault(string $page): string
    {
        return "{$page} is not named a layout";
    }

    private function misplacedFault(string $page): string
    {
        return "{$page} is not in a Layouts folder";
    }
}
