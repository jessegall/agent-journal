<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The places a Vue template outside the kit draws a control of its own where the library has one: a raw form or
 * dialog element, or a role the kit's components already carry. Each fault is "line<TAB>element", where the element is
 * a raw tag, `role=name` or `floating`.
 *
 * @extends CodeValidator<string>
 */
final readonly class LibraryReuseValidator extends CodeValidator
{
    /**
     * Each raw element and the library component to use in its place.
     */
    public const array ELEMENTS = [
        'button' => 'Button or IconButton',
        'input' => 'Input or Field',
        'textarea' => 'Textarea',
        'select' => 'ListBox or SegmentedControl',
        'dialog' => 'Dialog',
    ];

    /**
     * Each role and the library component that already carries it.
     */
    public const array ROLES = [
        'dialog' => 'Dialog',
        'alertdialog' => 'ConfirmAction',
        'menu' => 'Menu',
        'menuitem' => 'MenuItem',
        'menuitemcheckbox' => 'MenuItem',
        'menuitemradio' => 'MenuItem',
        'tab' => 'Tabs',
        'tablist' => 'Tabs',
        'tabpanel' => 'TabPanel',
        'listbox' => 'ListBox',
        'option' => 'ListBox',
        'switch' => 'Toggle',
        'radiogroup' => 'SegmentedControl',
        'radio' => 'SegmentedControl',
        'tooltip' => 'Tooltip',
        'meter' => 'Meter',
        'progressbar' => 'Meter',
    ];

    /**
     * An anchored floating surface drawn by hand, positioned and lifted the way the kit's Popover and Menu are, which
     * then lacks their outside press, Escape and focus return.
     */
    public const string FLOATING = 'floating';

    /**
     * The floating classes.
     */
    private const string FLOATING_CLASSES = '/\babsolute\b.*\bshadow-(?:pop|\(--shadow-pop\))'
        .'|\bshadow-(?:pop|\(--shadow-pop\)).*\babsolute\b/';

    /**
     * Generated frontend folders.
     */
    private const array SKIPPED = [
        '/generated/',
        '/actions/',
        '/routes/',
    ];

    /**
     * The tags.
     */
    private const string TAGS = <<<'PATTERN'
        ~<!--.*?-->(*SKIP)(*F)|<[a-zA-Z][\w.-]*(?:[^<>"']|"[^"]*"|'[^']*')*>~s
        PATTERN;

    /**
     * The role.
     */
    private const string ROLE = <<<'PATTERN'
        ~
        "[^"]*"(*SKIP)(*F) | '[^']*'(*SKIP)(*F)
        | (?<=\s) (?|
            role \s*=\s* (?| "([^"]*)" | '([^']*)' | ([^\s"'>/]+) )
            | (?:v-bind)?:role \s*=\s* (?| "'([^']*)'" | '"([^"]*)"' )
        )
        ~ix
        PATTERN;

    // ----------[ Rule ]----------

    /**
     * @param  string  $root  the folder the faults' paths start from; none judges the project
     */
    public function __construct(private string $root = '') {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        if ($this->root === '') {
            return 'library-reuse:1';
        }

        return 'library-reuse:1:'.hash('sha1', $this->root);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            ...ParsedFile::filesMatching(base_path('domain/*/resources/js')),
        ];
    }

    /**
     * Every offending element of the project as `path:line:element`.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_keys($this->offendersOf($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(rtrim($this->rootFolder(), '/')) + 1);

        if (self::isSkipped($path)) {
            return [];
        }

        $template = self::templateOf($file->code);
        $found = self::roleOffenders($template['text'], $template['firstLine']);
        $elements = '/<('.implode('|', array_keys(self::ELEMENTS)).')(?=[\s>\/]|$)/';

        foreach (explode("\n", $template['text']) as $index => $line) {
            $number = $template['firstLine'] + $index;

            self::regexMatchAll($elements, $line, $elementMatches);

            foreach ($elementMatches[1] as $element) {
                $found["{$number}:{$element}"] = "{$number}\t{$element}";
            }

            if (self::regexMatch(self::FLOATING_CLASSES, $line) === 1) {
                $found["{$number}:".self::FLOATING] = "{$number}\t".self::FLOATING;
            }
        }

        return array_values($found);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Use the library component named on each line instead.';
    }

    /**
     * Every offending element of the files as `path:element`, keyed by `path:line:element` and sorted by that key,
     * paths from the root the validator was built with.
     *
     * @param  array<string, list<string>>  $findings
     * @return array<string, string>
     */
    public function offendersOf(array $findings): array
    {
        $found = [];
        $root = rtrim($this->rootFolder(), '/').'/';

        foreach ($findings as $absolute => $faults) {
            $path = str_starts_with($absolute, $root) ? substr($absolute, strlen($root)) : $absolute;

            foreach ($faults as $fault) {
                [$line, $element] = explode("\t", $fault);

                $found["{$path}:{$line}:{$element}"] = "{$path}:{$element}";
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * The component the library offers in place of an offending `element` or `role=name`.
     */
    public static function componentFor(string $element): string
    {
        if (str_starts_with($element, 'role=')) {
            return self::ROLES[substr($element, 5)];
        }

        if ($element === self::FLOATING) {
            return 'Popover or Menu';
        }

        return self::ELEMENTS[$element];
    }

    /**
     * @param  string  $template
     * @param  int  $firstLine
     * @return array<string, string>
     */
    private static function roleOffenders(string $template, int $firstLine): array
    {
        self::regexMatchAll(self::TAGS, $template, $tags, PREG_OFFSET_CAPTURE);

        $found = [];

        foreach ($tags[0] as [$tag, $tagOffset]) {
            self::regexMatchAll(self::ROLE, $tag, $attributes, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

            foreach ($attributes as $attribute) {
                $offset = $tagOffset + $attribute[0][1];
                $line = $firstLine + substr_count($template, "\n", 0, $offset);
                $roles = self::regexSplit('/\s+/', trim($attribute[1][0]));

                foreach ($roles as $role) {
                    if (isset(self::ROLES[$role])) {
                        $found["{$line}:role={$role}"] = "{$line}\trole={$role}";
                    }
                }
            }
        }

        return $found;
    }

    /**
     * The file's outer template and the line it starts on; a file without one has no template text.
     *
     * @param  string  $source
     * @return array{text: string, firstLine: int}
     */
    private static function templateOf(string $source): array
    {
        $start = strpos($source, '<template');
        $end = strrpos($source, '</template>');

        if ($start === false || $end === false) {
            return [
                'text' => '',
                'firstLine' => 1,
            ];
        }

        return [
            'text' => substr($source, $start, $end - $start),
            'firstLine' => substr_count(substr($source, 0, $start), "\n") + 1,
        ];
    }

    /**
     * @return string
     */
    private function rootFolder(): string
    {
        if ($this->root === '') {
            return base_path();
        }

        return $this->root;
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isSkipped(string $path): bool
    {
        $isKit = str_starts_with($path, 'resources/js/components/');

        return $isKit || array_any(self::SKIPPED, fn (string $folder) => str_contains("/{$path}", $folder));
    }

    // ----------[ Tests ]----------

    /**
     * Vue code outside the kit reuses the library's controls instead of drawing its own. It fails on every place it finds.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a raw button a textarea opened on its line an menu role and a floating surface are caught', [
                        'tests/Fixtures/LibraryReuse',
                        'tests/Fixtures/LibraryReuse/LocalMenu.vue',
                    ], [
                        'tests/Fixtures/LibraryReuse/LocalMenu.vue:11:floating',
                        'tests/Fixtures/LibraryReuse/LocalMenu.vue:6:role=menu',
                        'tests/Fixtures/LibraryReuse/LocalMenu.vue:7:button',
                        'tests/Fixtures/LibraryReuse/LocalMenu.vue:8:textarea',
                    ], configuredValidator: new LibraryReuseValidator(base_path())),
                    new FixtureCase('library roles are caught on any tag outside the library', ['tests/Fixtures/LibraryRoles'], [
                        'domain/Notes/resources/js/components/Progress.vue:2:role=progressbar',
                        'domain/Notes/resources/js/components/Progress.vue:3:role=meter',
                        'domain/Notes/resources/js/components/Progress.vue:4:role=tab',
                        'domain/Notes/resources/js/components/Progress.vue:5:role=tablist',
                        'domain/Notes/resources/js/components/Progress.vue:6:role=menuitemcheckbox',
                        'domain/Notes/resources/js/components/Progress.vue:7:role=alertdialog',
                    ], configuredValidator: new LibraryReuseValidator(base_path('tests/Fixtures/LibraryRoles'))),
                ];
            }

            /**
             * The use the library.
             */
            private const string USE_THE_LIBRARY = 'Use the library component named on each line instead.';

            public function test_a_raw_button_a_textarea_opened_on_its_line_an_menu_role_and_a_floating_surface_are_caught(): void
            {
                $root = base_path();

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

                foreach (CodeValidatorRegistry::findingsOf(LibraryReuseValidator::class) as $location) {
                    $element = substr($location, strrpos($location, ':') + 1);

                    $found[] = $location.' use '.LibraryReuseValidator::componentFor($element);
                }

                $this->assertSame([], $found, self::USE_THE_LIBRARY);
            }

            public function test_library_roles_are_caught_on_any_tag_outside_the_library(): void
            {
                $root = base_path('tests/Fixtures/LibraryRoles');
                $found = self::offendersIn($root, [$root.'/domain', $root.'/resources']);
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
             * Every offending element under the folders as `path:element`, keyed by `path:line:element`, paths from the root.
             *
             * @param  string  $root
             * @param  list<string>  $folders
             * @return array<string, string>
             */
            private static function offendersIn(string $root, array $folders): array
            {
                $validator = new LibraryReuseValidator($root);

                return $validator->offendersOf(CodeValidatorRegistry::findingsByFile($validator, $folders));
            }
        };
    }
}
