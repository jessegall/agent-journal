<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\LibraryReuse;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Vue code outside the kit reuses the library's controls instead of drawing its own. It fails on every place it finds.
 */
final class LibraryReuseTest extends TestCase
{
    private const string USE_THE_LIBRARY = 'Use the library component named on each line instead.';

    public function test_a_raw_button_a_textarea_opened_on_its_line_an_menu_role_and_a_floating_surface_are_caught(): void
    {
        $root = dirname(__DIR__, 2);

        $found = LibraryReuse::in($root, [$root.'/tests/Fixtures/LibraryReuse']);

        $this->assertSame(
            [
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:floating',
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:role=menu',
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:button',
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:textarea',
            ],
            array_values(array_unique($found)),
        );
    }

    public function test_no_vue_code_outside_the_kit_draws_a_control_the_library_has(): void
    {
        $found = [];

        foreach (array_keys($this->offenders()) as $location) {
            $element = substr($location, strrpos($location, ':') + 1);
            $found[] = $location.' use '.LibraryReuse::componentFor($element);
        }

        $this->assertSame([], $found, self::USE_THE_LIBRARY);
    }

    public function test_library_roles_are_caught_on_any_tag_outside_the_library(): void
    {
        $root = dirname(__DIR__).'/Fixtures/LibraryRoles';
        $found = LibraryReuse::in($root, [$root.'/domain', $root.'/resources']);
        $component = 'domain/Notes/resources/js/components/Progress.vue';

        $this->assertSame(
            [
                "{$component}:role=progressbar",
                "{$component}:role=meter",
                "{$component}:role=tab",
                "{$component}:role=tablist",
                "{$component}:role=menuitemcheckbox",
                "{$component}:role=alertdialog",
            ],
            array_values($found),
        );
    }

    /**
     * @return array<string, string>
     */
    private function offenders(): array
    {
        $root = dirname(__DIR__, 2);

        return LibraryReuse::in(
            $root,
            [$root.'/resources/js', ...DomainFileReader::pathsMatching($root.'/domain/*/resources/js')],
        );
    }
}
