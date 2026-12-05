<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\LibraryReuse;

/**
 * Vue code outside the kit reuses the library's controls instead of drawing its own.
 * Today's offenders are listed in a baseline that may only shrink: an offender outside it fails, and a listed one that
 * no longer offends fails until its line is removed.
 */
final class LibraryReuseTest extends TestCase
{
    private const string BASELINE = __DIR__.'/Support/library-reuse-baseline.txt';

    private const string USE_THE_LIBRARY = 'Use the library component named on each line instead.';

    private const string SHRINK_THE_BASELINE = 'These no longer offend: remove their lines from the baseline.';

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
        $baseline = self::baseline();
        $new = [];

        foreach ($this->offenders() as $location => $offender) {
            if (! in_array($offender, $baseline, true)) {
                $element = substr($location, strrpos($location, ':') + 1);
                $new[] = $location.' use '.LibraryReuse::componentFor($element);
            }
        }

        $this->assertSame([], $new, self::USE_THE_LIBRARY);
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

    public function test_the_baseline_only_shrinks(): void
    {
        $offenders = array_values(array_unique($this->offenders()));

        $this->assertSame(
            [],
            array_values(array_diff(self::baseline(), $offenders)),
            self::SHRINK_THE_BASELINE,
        );
    }

    /**
     * @return array<string, string>
     */
    private function offenders(): array
    {
        $root = dirname(__DIR__, 2);

        return LibraryReuse::in($root, [$root.'/resources/js', ...glob($root.'/domain/*/resources/js') ?: []]);
    }

    /**
     * @return list<string>
     */
    private static function baseline(): array
    {
        $lines = file(self::BASELINE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_values(array_filter($lines, fn (string $line): bool => ! str_starts_with($line, '#')));
    }
}
