<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Terminal menus are made of the parts the shell menu library draws: a screen's sections are of the types the library
 * knows, and no script outside the library draws on the terminal itself. Each fault is "<path>:<fault>".
 *
 * @extends CodeValidator<string>
 */
final readonly class TerminalMenuComponentValidator extends CodeValidator
{
    /**
     * The section types resources/terminal/lib/menu.sh draws, as DRAWN_SECTIONS in lib/screen-requests.sh names them.
     */
    private const array DRAWN_SECTIONS = [
        'mark',
        'details',
        'header',
        'text',
        'list',
        'button',
        'confirm',
        'notice',
        'field',
        'tabs',
        'progress',
        'keys',
        'steps',
        'space',
    ];

    /**
     * What a script writes when it draws on the terminal itself: an escape sequence or the terminal's own drawing tool.
     */
    private const array DRAWING_MARKS = [
        '\033[',
        '\e[',
        ' tput ',
        '(tput ',
    ];

    /**
     * The folder of the menu library, the one place that draws on the terminal.
     */
    private const string LIBRARY = 'resources/terminal/lib/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'terminal-menu-components:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.json',
            '*.sh',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('installer'),
            base_path('resources/terminal'),
            base_path('install.sh'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (str_ends_with($path, '.json')) {
            return self::unknownSectionsOf($path, $file->code);
        }

        return self::drawingOf($path, $file->code);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Build each terminal screen from the menu library\'s parts and draw only through resources/terminal/lib/menu.sh.';
    }

    /**
     * A fault for each section of a screen whose type the library does not draw, and one when the screen does not show
     * that Esc leaves it; nothing for a file that is no screen.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<string>
     */
    private static function unknownSectionsOf(string $path, string $code): array
    {
        $screen = json_decode($code, true);
        $sections = is_array($screen) ? $screen['sections'] ?? null : null;

        if (! is_array($sections)) {
            return [];
        }

        $faults = [];
        $showsEscape = false;

        foreach ($sections as $section) {
            $type = is_array($section) ? (string) ($section['type'] ?? '') : '';

            if (! in_array($type, self::DRAWN_SECTIONS, true)) {
                $faults[] = "{$path}:the section {$type} is no part of the menu library";
            }

            $showsEscape = $showsEscape || self::namesEscape($section);
        }

        if (! $showsEscape) {
            $faults[] = "{$path}:the screen does not show that Esc leaves it";
        }

        return $faults;
    }

    /**
     * Whether the section is a key line that lists Esc.
     *
     * @param  mixed  $section
     * @return bool
     */
    private static function namesEscape(mixed $section): bool
    {
        $keys = is_array($section) && ($section['type'] ?? '') === 'keys' ? $section['keys'] ?? [] : [];

        return in_array('Esc', array_column(is_array($keys) ? $keys : [], 'key'), true);
    }

    /**
     * A fault when a script outside the menu library draws on the terminal itself.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<string>
     */
    private static function drawingOf(string $path, string $code): array
    {
        if (str_starts_with($path, self::LIBRARY)) {
            return [];
        }

        foreach (self::DRAWING_MARKS as $mark) {
            if (str_contains($code, $mark)) {
                return [
                    "{$path}:draws on the terminal itself; show a screen through the menu library",
                ];
            }
        }

        return [];
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $folder = 'tests/Fixtures/TerminalMenuComponentValidator';

                return [
                    new FixtureCase(
                        'a screen with a section the library does not draw fails',
                        [
                            "{$folder}/menus/bad.json",
                        ],
                        [
                            "{$folder}/menus/bad.json:the section banner is no part of the menu library",
                        ],
                    ),
                    new FixtureCase(
                        'a screen whose key line does not list Esc fails',
                        [
                            "{$folder}/menus/no-escape.json",
                        ],
                        [
                            "{$folder}/menus/no-escape.json:the screen does not show that Esc leaves it",
                        ],
                    ),
                    new FixtureCase(
                        'a script that draws on the terminal itself fails',
                        [
                            "{$folder}/scripts/bad.sh",
                        ],
                        [
                            "{$folder}/scripts/bad.sh:draws on the terminal itself; show a screen through the menu library",
                        ],
                    ),
                    new FixtureCase(
                        'a screen of library parts and a script that shows it through the library pass',
                        [
                            "{$folder}/menus/good.json",
                            "{$folder}/scripts/good.sh",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
