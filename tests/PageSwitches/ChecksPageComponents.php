<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View;

/**
 * Checks of each page a test opens that the parts it names are there, such as the component of a panel: the browser shows
 * an empty panel for one that is not.
 */
trait ChecksPageComponents
{
    /**
     * Asserts that the file of every component the page names exists.
     */
    private function assertComponentsExist(TestResponse $response): void
    {
        $original = $response->original ?? null;
        $page = $original instanceof View ? ($original->getData()['page'] ?? []) : $original;

        if (! is_array($page) || ! is_array($page['props'] ?? null)) {
            return;
        }

        foreach (self::componentFilesIn($page['props']) as $file) {
            $this->assertTrue(File::exists(base_path($file)), "The page names a component that does not exist: {$file}");
        }
    }

    /**
     * The Vue files of the components among the values, however deep: each is an owner and a path.
     *
     * @param  array<array-key, mixed>  $values
     * @return iterable<string>
     */
    private static function componentFilesIn(array $values): iterable
    {
        if (array_keys($values) === ['owner', 'path'] && is_string($values['path'])) {
            $folder = $values['owner'] === null ? 'resources/js' : "domain/{$values['owner']}/resources/js";

            yield "{$folder}/{$values['path']}.vue";

            return;
        }

        foreach (array_filter($values, is_array(...)) as $inner) {
            yield from self::componentFilesIn($inner);
        }
    }
}
