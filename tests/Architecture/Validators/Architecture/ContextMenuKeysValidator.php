<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Http\Menus\Contracts\ContextMenu;
use Override;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every menu key the frontend binds is the key of a context menu, and no two context menus share a key: per file it
 * gives the keys the PHP menus declare and the literal keys a component binds.
 *
 * @phpstan-type Fact array{key: string, where: string, isMenu: bool}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ContextMenuKeysValidator extends CodeValidator
{
    /**
     * The constant that holds a context menu's key.
     */
    private const string KEY_CONSTANT = 'KEY';

    /**
     * A key bound by useMenuTarget.
     */
    private const string TARGET_KEY = '/useMenuTarget\(\s*\(\)\s*=>\s*\(\{\s*key:\s*"([^"]+)"/';

    /**
     * A literal mark on an element: its key before the first slash.
     */
    private const string LITERAL_MARK = '/(?<![:\w-])data-context-menu="([^"\/]+)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'context-menu-keys:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.ts',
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
            base_path('app'),
            ...self::domainCode(),
            base_path('resources/js'),
            ...self::domainFolders('resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.php')) {
            return self::menusOf($file);
        }

        if (str_ends_with($file->path, '.test.ts')) {
            return [];
        }

        return self::boundKeysOf($file);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $menus = array_values(array_filter($all, static fn (array $fact): bool => $fact['isMenu']));
        $registered = array_column($menus, 'key');
        $bound = array_values(array_filter($all, static fn (array $fact): bool => ! $fact['isMenu'] && ! in_array($fact['key'], $registered, true)));
        $counts = array_count_values($registered);
        $twice = array_keys(array_filter($counts, static fn (int $count): bool => $count > 1));

        return [
            ...array_map(static fn (array $fact): string => "{$fact['where']} binds {$fact['key']}, which no context menu declares", $bound),
            ...array_map(static fn (string $key): string => "{$key} is the key of two context menus", $twice),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Bind only the key of a registered context menu, and give each context menu a KEY of its own.';
    }

    // ----------[ Internals ]----------

    /**
     * The keys of the context menus the file declares.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private static function menusOf(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();
            $key = self::keyOf($class);
            $isMenu = $name !== null && $key !== null && self::isContextMenu($file, $name);

            if ($isMenu) {
                $facts[] = [
                    'key' => $key,
                    'where' => $name,
                    'isMenu' => true,
                ];
            }
        }

        return $facts;
    }

    /**
     * Whether the class is a context menu.
     */
    private static function isContextMenu(ParsedFile $file, string $name): bool
    {
        $reflector = $file->reflectorOf($name);

        return $reflector->isDefined() && $reflector->get()->implements(ContextMenu::class);
    }

    /**
     * The key the class's KEY constant holds; none for a class without one.
     */
    private static function keyOf(Class_ $class): string|null
    {
        foreach ($class->getConstants() as $constants) {
            foreach ($constants->consts as $constant) {
                $isKey = $constant->name->toString() === self::KEY_CONSTANT && $constant->value instanceof String_;

                if ($isKey) {
                    return $constant->value->value;
                }
            }
        }

        return null;
    }

    /**
     * The literal keys the file binds to a menu.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private static function boundKeysOf(ParsedFile $file): array
    {
        self::regexMatchAll(self::TARGET_KEY, $file->code, $targets);
        self::regexMatchAll(self::LITERAL_MARK, $file->code, $marks);

        $where = substr($file->path, strlen(base_path()) + 1);
        $keys = array_unique([...$targets[1], ...$marks[1]]);

        return array_values(array_map(static fn (string $key): array => [
            'key' => $key,
            'where' => $where,
            'isMenu' => false,
        ], $keys));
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
                return [
                    new FixtureCase(
                        'a key no menu declares is found, a declared one is left, and a key two menus share is found',
                        [
                            'tests/Fixtures/ContextMenuKeys',
                        ],
                        [
                            'tests/Fixtures/ContextMenuKeys/NoteLine.vue binds notes.entyr, which no context menu declares',
                            'notes.entry is the key of two context menus',
                        ],
                    ),
                ];
            }
        };
    }
}
