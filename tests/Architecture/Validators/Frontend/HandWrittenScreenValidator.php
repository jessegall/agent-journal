<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A terminal screen written by hand: a screen file of the installer or the terminal that no backend menu class writes
 * with #[Pregenerated]. Each fault is "<path>".
 *
 * @extends CodeValidator<array{screens: list<string>, written: list<string>}>
 */
final readonly class HandWrittenScreenValidator extends CodeValidator
{
    /**
     * The attribute.
     */
    private const string ATTRIBUTE = 'Pregenerated';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'hand-written-screens:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.json',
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
            base_path('installer'),
            base_path('resources/terminal'),
            base_path('app/Http/TerminalMenus'),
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

        if (str_ends_with($path, '.json')) {
            if (self::isScreen($file->code)) {
                return [
                    [
                        'screens' => [
                            $path,
                        ],
                        'written' => [],
                    ],
                ];
            }

            return [];
        }

        $written = array_map(self::pathOf(...), NodeIndex::find($file->statements, self::isPregenerated(...)));

        if ($written === []) {
            return [];
        }

        return [
            [
                'screens' => [],
                'written' => array_values(array_filter($written)),
            ],
        ];
    }

    /**
     * The screen files no menu class writes.
     *
     * @param  array<string, list<array{screens: list<string>, written: list<string>}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $screens = [];
        $written = [];

        foreach ($facts as $found) {
            foreach ($found as $fact) {
                $screens = [
                    ...$screens,
                    ...$fact['screens'],
                ];

                $written = [
                    ...$written,
                    ...$fact['written'],
                ];
            }
        }

        return array_values(array_diff($screens, $written));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write each terminal screen as a TerminalMenu class with #[Pregenerated] and let php artisan terminal:files write its file.';
    }

    /**
     * Whether the JSON is a screen: an object with sections.
     */
    private static function isScreen(string $code): bool
    {
        $screen = json_decode($code, true);

        return is_array($screen) && is_array($screen['sections'] ?? null);
    }

    /**
     * Whether the node is the #[Pregenerated] attribute.
     */
    private static function isPregenerated(mixed $node): bool
    {
        return $node instanceof Attribute && $node->name->getLast() === self::ATTRIBUTE;
    }

    /**
     * The path the attribute writes; empty when it is not written plainly.
     */
    private static function pathOf(Node $attribute): string
    {
        $value = $attribute instanceof Attribute ? $attribute->args[0]->value ?? null : null;

        if ($value instanceof String_) {
            return $value->value;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A screen file no class writes is found; one a class writes and a JSON file that is no screen are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The folder.
             */
            private const string FOLDER = 'tests/Fixtures/HandWrittenScreens';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a screen file no menu class writes is found',
                        [
                            self::FOLDER.'/menus/written.json',
                            self::FOLDER.'/menus/by-hand.json',
                            self::FOLDER.'/menus/settings.json',
                            self::FOLDER.'/WrittenMenu.php',
                        ],
                        [
                            self::FOLDER.'/menus/by-hand.json',
                        ],
                    ),
                ];
            }
        };
    }
}
