<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A terminal screen's key hint is an action object on a key class, never a key data built from two texts: only the
 * menu library's actions make a MenuKeyData. Each fault is "<path>:<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class MenuKeyActionValidator extends CodeValidator
{
    /**
     * The folder whose action classes make the key data of a hint.
     */
    private const string ACTIONS = 'app/Http/TerminalMenus/Actions/';

    /**
     * The ways a key data is made by hand.
     *
     * @var list<string>
     */
    private const array HAND_MADE = [
        'MenuKeyData::from(',
        'new MenuKeyData(',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'menu-key-actions:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (str_starts_with($path, self::ACTIONS)) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $isHandMade = self::makesKeyData($line);

            if ($isHandMade) {
                $lineNumber = $index + 1;

                $faults[] = "{$path}:{$lineNumber}";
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
        return 'Give a screen its key hints as action objects on key classes, such as Menu::keys([new Choose(), new GoBack()]); never build a MenuKeyData from texts.';
    }

    /**
     * Whether a line of code makes a key data by hand.
     */
    private static function makesKeyData(string $line): bool
    {
        foreach (self::HAND_MADE as $way) {
            if (str_contains($line, $way)) {
                return true;
            }
        }

        return false;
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
                $folder = 'tests/Fixtures/MenuKeyActionValidator';

                return [
                    new FixtureCase(
                        'a menu that builds a key hint from two texts fails',
                        [
                            "{$folder}/HandMadeKeysMenu.php",
                        ],
                        [
                            "{$folder}/HandMadeKeysMenu.php:13",
                        ],
                    ),
                    new FixtureCase(
                        'a menu whose key hints are action objects passes',
                        [
                            "{$folder}/ActionKeysMenu.php",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
