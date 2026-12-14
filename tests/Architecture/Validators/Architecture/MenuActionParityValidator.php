<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Http\Menus\Actions\MenuActionData;
use Override;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every menu action has an executor in its owner's table and every executor has its action: per file it gives the
 * concrete menu actions with their type, and the types of a table with the generated type each executor takes.
 *
 * @phpstan-type Fact array{owner: string, type: string, name: string, file: string, isExecutor: bool}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class MenuActionParityValidator extends CodeValidator
{
    /**
     * The constant that names the type of a menu action.
     */
    private const string TYPE_CONSTANT = 'TYPENAME';

    /**
     * The file that holds the executor table of core or of a domain.
     */
    private const string TABLE_FILE = 'menuActions.ts';

    /**
     * The owner of a file outside every domain.
     */
    private const string CORE = 'core';

    /**
     * One executor of a table: its type and the generated type its execute takes.
     */
    private const string EXECUTOR = '/"?([a-z][\w.-]*)"?:\s*\{\s*execute:\s*(?:async\s*)?\(\s*action:\s*(\w+)/';

    /**
     * The folder of a domain in a path, for its owner.
     */
    private const string DOMAIN_FOLDER = '#/domain/((?:core/)?[^/]+)/#i';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'menu-action-parity:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            self::TABLE_FILE,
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
            base_path('resources/js/shared'),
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
            return $this->actionsOf($file);
        }

        return self::executorsOf($file);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $actions = array_values(array_filter($all, static fn (array $fact): bool => ! $fact['isExecutor']));
        $executors = array_values(array_filter($all, static fn (array $fact): bool => $fact['isExecutor']));

        return [
            ...self::actionsWithoutExecutor($actions, $executors),
            ...self::executorsWithoutAction($actions, $executors),
            ...self::typesTwice($actions),
            ...self::typesTwice($executors),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give each menu action one executor in its owner\'s menuActions.ts, keyed by its TYPENAME and taking its generated type.';
    }

    // ----------[ Internals ]----------

    /**
     * The concrete menu actions the file declares.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private function actionsOf(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();
            $type = self::typeOf($class);
            $isAction = $name !== null && $type !== null && self::isConcreteAction($file, $name);

            if ($isAction) {
                $facts[] = [
                    'owner' => self::ownerOf($file->path),
                    'type' => $type,
                    'name' => self::shortName($name),
                    'file' => self::relative($file->path),
                    'isExecutor' => false,
                ];
            }
        }

        return $facts;
    }

    /**
     * Whether the class is a menu action that is not abstract.
     */
    private static function isConcreteAction(ParsedFile $file, string $name): bool
    {
        $reflector = $file->reflectorOf($name);

        return $reflector->isDefined() && $reflector->get()->isSubclassOf(MenuActionData::class) && ! $reflector->get()->isAbstract();
    }

    /**
     * The type the class's TYPENAME names; none for a class without one.
     */
    private static function typeOf(Class_ $class): string|null
    {
        foreach ($class->getConstants() as $constants) {
            foreach ($constants->consts as $constant) {
                $isType = $constant->name->toString() === self::TYPE_CONSTANT && $constant->value instanceof String_;

                if ($isType) {
                    return $constant->value->value;
                }
            }
        }

        return null;
    }

    /**
     * The executors of the table the file holds.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private static function executorsOf(ParsedFile $file): array
    {
        self::regexMatchAll(self::EXECUTOR, $file->code, $matches, PREG_SET_ORDER);

        $owner = self::ownerOf($file->path);
        $relative = self::relative($file->path);

        $facts = [];

        /** @var list<array{0: string, 1: string, 2: string}> $matches */
        foreach ($matches as [, $type, $name]) {
            $facts[] = [
                'owner' => $owner,
                'type' => $type,
                'name' => $name,
                'file' => $relative,
                'isExecutor' => true,
            ];
        }

        return $facts;
    }

    /**
     * Each action whose owner's table has no executor for its type, or one that takes another generated type.
     *
     * @param  list<Fact>  $actions
     * @param  list<Fact>  $executors
     * @return list<string>
     */
    private static function actionsWithoutExecutor(array $actions, array $executors): array
    {
        $findings = [];

        foreach ($actions as $action) {
            $matching = array_filter($executors, static fn (array $executor): bool => $executor['owner'] === $action['owner'] && $executor['type'] === $action['type']);
            $executor = array_values($matching)[0] ?? null;

            if ($executor === null) {
                $findings[] = "{$action['type']}: {$action['name']} ({$action['file']}) has no executor in the menuActions.ts of its owner";
            } elseif ($executor['name'] !== $action['name']) {
                $findings[] = "{$action['type']}: the executor in {$executor['file']} takes {$executor['name']}, not {$action['name']}";
            }
        }

        return $findings;
    }

    /**
     * Each executor whose owner declares no menu action of its type.
     *
     * @param  list<Fact>  $actions
     * @param  list<Fact>  $executors
     * @return list<string>
     */
    private static function executorsWithoutAction(array $actions, array $executors): array
    {
        $findings = [];

        foreach ($executors as $executor) {
            $hasAction = array_any($actions, static fn (array $action): bool => $action['owner'] === $executor['owner'] && $action['type'] === $executor['type']);

            if (! $hasAction) {
                $findings[] = "{$executor['type']}: the executor in {$executor['file']} runs no menu action of its owner";
            }
        }

        return $findings;
    }

    /**
     * Each type that stands twice among the facts.
     *
     * @param  list<Fact>  $facts
     * @return list<string>
     */
    private static function typesTwice(array $facts): array
    {
        $counts = array_count_values(array_column($facts, 'type'));
        $twice = array_keys(array_filter($counts, static fn (int $count): bool => $count > 1));

        return array_map(static fn (string $type): string => "{$type}: stands twice", $twice);
    }

    /**
     * The owner of a file: the folder of its domain, or core.
     */
    private static function ownerOf(string $path): string
    {
        $isDomain = self::regexMatch(self::DOMAIN_FOLDER, $path, $match) === 1;

        if ($isDomain) {
            return strtolower($match[1]);
        }

        return self::CORE;
    }

    /**
     * The path of the file inside the project.
     */
    private static function relative(string $path): string
    {
        return substr($path, strlen(base_path()) + 1);
    }

    /**
     * The name of the class without its namespace.
     */
    private static function shortName(string $name): string
    {
        return class_basename($name);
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
                        'an action without its executor, an executor without its action and one that takes another type are found',
                        [
                            'tests/Fixtures/MenuActionParity',
                        ],
                        [
                            'notes.pin: PinNoteMenuActionData (tests/Fixtures/MenuActionParity/Domain/Notes/PinNoteMenuActionData.php) has no executor in the menuActions.ts of its owner',
                            'notes.share: the executor in tests/Fixtures/MenuActionParity/Domain/Notes/resources/js/menuActions.ts takes ArchiveNoteMenuActionData, not ShareNoteMenuActionData',
                            'notes.forget: the executor in tests/Fixtures/MenuActionParity/Domain/Notes/resources/js/menuActions.ts runs no menu action of its owner',
                        ],
                    ),
                ];
            }
        };
    }
}
