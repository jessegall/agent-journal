<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\LibraryReuseValidator;
use Tests\Architecture\TestCase;

/**
 * Vue code outside the kit reuses the library's controls instead of drawing its own. It fails on every place it finds.
 */
final class LibraryReuseTest extends TestCase
{
    private const string USE_THE_LIBRARY = 'Use the library component named on each line instead.';

    public function test_a_raw_button_a_textarea_opened_on_its_line_an_menu_role_and_a_floating_surface_are_caught(): void
    {
        $root = dirname(__DIR__, 2);

        $found = self::offendersIn($root, [$root.'/tests/Fixtures/LibraryReuse']);

        $actual = array_values(array_unique($found));
        $this->assertSame(
            [
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:floating',
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:role=menu',
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:button',
                'tests/Fixtures/LibraryReuse/LocalMenu.vue:textarea',
            ],
            $actual,
        );
    }

    public function test_no_vue_code_outside_the_kit_draws_a_control_the_library_has(): void
    {
        $found = [];

        foreach (ArchitectureTester::findingsOf(LibraryReuseValidator::class) as $location) {
            $element = substr($location, strrpos($location, ':') + 1);
            $found[] = $location.' use '.LibraryReuseValidator::componentFor($element);
        }

        $this->assertSame([], $found, self::USE_THE_LIBRARY);
    }

    public function test_library_roles_are_caught_on_any_tag_outside_the_library(): void
    {
        $root = dirname(__DIR__).'/Fixtures/LibraryRoles';
        $found = self::offendersIn($root, [$root.'/domain', $root.'/resources']);
        $component = 'domain/Notes/resources/js/components/Progress.vue';

        $actual = array_values($found);
        $this->assertSame(
            [
                "{$component}:role=progressbar",
                "{$component}:role=meter",
                "{$component}:role=tab",
                "{$component}:role=tablist",
                "{$component}:role=menuitemcheckbox",
                "{$component}:role=alertdialog",
            ],
            $actual,
        );
    }

    /**
     * Every offending element under the folders as `path:element`, keyed by `path:line:element`, paths from the root.
     *
     * @param  list<string>  $folders
     * @return array<string, string>
     */
    private static function offendersIn(string $root, array $folders): array
    {
        $validator = new LibraryReuseValidator($root);

        return $validator->offendersOf(ArchitectureTester::findingsByFile($validator, $folders));
    }
}
