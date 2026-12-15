<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines of a script that write into a screen's sections or items, where the screen's own menu class says what it
 * shows and the script only hands it values. The menu library itself fills a screen. Each fault is "<path>:line <n>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ScreenWriteValidator extends CodeValidator
{
    /**
     * An assignment to .sections or .items, or to a path that ends in one of them.
     */
    private const string SCREEN_WRITE = <<<'PATTERN'
~\.(?:sections|items)(?:\[[^\]]*\])?\)?\s*(?:\|=|\+=|=(?!=))~
PATTERN;

    /**
     * The files of the menu library, which fill and draw every screen.
     *
     * @var list<string>
     */
    private const array MENU_LIBRARY = [
        'resources/terminal/lib/menu.sh',
        'resources/terminal/menu-state.jq',
        'resources/terminal/screen-fill.jq',
        'resources/terminal/screen-offline.jq',
        'resources/terminal/screen-draw.jq',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'screen-writes:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.sh',
            '*.jq',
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
            base_path('scripts'),
            base_path('install.sh'),
            base_path('update.sh'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (in_array($path, self::MENU_LIBRARY, true)) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $isComment = str_starts_with(ltrim($line), '#');

            if ($isComment) {
                continue;
            }

            if (self::regexMatch(self::SCREEN_WRITE, $line) === 1) {
                $faults[] = "{$path}:line ".($index + 1);
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let the menu class say what a screen shows: a script hands the screen its values, and a list of items only the machine knows repeats its item with Menu::repeatedList.';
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
                $bad = 'tests/Fixtures/ScreenWriteValidator/bad.sh';

                return [
                    new FixtureCase(
                        'a script that writes a screen\'s items or sections fails on each line',
                        [
                            $bad,
                        ],
                        [
                            "{$bad}:line 5",
                            "{$bad}:line 9",
                        ],
                    ),
                    new FixtureCase('a script that hands values and reads sections passes', ['tests/Fixtures/ScreenWriteValidator/good.sh'], []),
                ];
            }
        };
    }
}
