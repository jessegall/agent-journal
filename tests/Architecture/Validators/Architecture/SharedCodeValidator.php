<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\AlikeCodeFinder;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * PHP that stands in more than one class with only its names and values changed, and so belongs in one: a method, or a
 * whole small class. Each group is one finding with all it holds.
 *
 * @phpstan-import-type Shape from AlikeCodeFinder
 *
 * @extends CodeValidator<Shape>
 */
final readonly class SharedCodeValidator extends CodeValidator
{
    /**
     * The steps a method has at least to be worth sharing, and the share of them two methods have in common.
     */
    private const int METHOD_STEP_MINIMUM = 40;

    private const float METHOD_SHARE = 0.8;

    /**
     * The steps a whole class has at least, and the share of them two classes have in common.
     */
    private const int CLASS_STEP_MINIMUM = 24;

    private const float CLASS_SHARE = 0.75;

    /**
     * Methods that list what is the class's own: the arguments a tool or a request takes, the columns a model sets, the
     * fields of a page's creation form, and a rule's or a tool's own tests and folders.
     */
    private const array LISTING_METHODS = ['schema', 'rules', 'create', 'casts', 'creationForms', 'tests', 'paths'];

    /**
     * Classes that only list what is their own: a domain, its API and its tools, a page, a dialog, a request, a refusal, a menu, a
     * placeholder, a search, a trigger, a setup option, a comparison, a keyword of the script language and a value
     * class.
     */
    private const string LISTING_CLASS = '/(?:Domain|Api|Tool|Page|Dialog|Layout|Request|Refused|Provider|Menu|Placeholder|Search|Trigger|SetupOption|Comparison|Keyword|Data|Dto|Resource)$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'shared-code:4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/AlikeCodeFinder.php')];
    }

    /**
     * The app, every domain, and the rules and refactor tools themselves, so a walk is never written twice there either.
     *
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
            base_path('tests/Architecture/Support'),
            base_path('tests/Architecture/Validators'),
            base_path('tools/refactoring/PHP'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $shapes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            if ($class->name === null || (! $class instanceof Class_ && ! $class instanceof Trait_)) {
                continue;
            }

            array_push($shapes, ...self::methodShapesOf($class), ...self::classShapeOf($class));
        }

        return $shapes;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        [$classes, $methods] = self::classesAndMethodsOf($facts);

        return array_map(self::namesOf(...), [
            ...AlikeCodeFinder::groupsOf($classes),
            ...AlikeCodeFinder::groupsOf($methods),
        ]);
    }

    /**
     * What is found among the files of an extension and between them and the journal's, without comparing the journal's
     * own with each other.
     *
     * @param  array<string, list<Shape>>  $own  the shapes of the extension's files, by path
     * @param  array<string, list<Shape>>  $journal  the shapes of the journal's files, by path
     * @return list<string>
     */
    public function findingsNear(array $own, array $journal): array
    {
        foreach ([$own, $journal] as $index => $files) {
            foreach ($files as $path => $shapes) {
                foreach ($shapes as $key => $shape) {
                    $files[$path][$key]['name'] = "{$path}:{$shape['location']} {$shape['name']}";
                }
            }

            if ($index === 0) {
                $own = $files;
            } else {
                $journal = $files;
            }
        }

        [$ownClasses, $ownMethods] = self::classesAndMethodsOf($own);
        [$classes, $methods] = self::classesAndMethodsOf($own + $journal);

        return array_map(self::namesOf(...), [
            ...AlikeCodeFinder::groupsHolding($classes, array_keys($ownClasses)),
            ...AlikeCodeFinder::groupsHolding($methods, array_keys($ownMethods)),
        ]);
    }

    /**
     * The shapes of all files, those of whole classes apart from those of methods, in the order of the files.
     *
     * @param  array<string, list<Shape>>  $facts
     * @return array{list<Shape>, list<Shape>}
     */
    private static function classesAndMethodsOf(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));

        return [
            array_values(array_filter($all, static fn (array $shape): bool => ! str_contains($shape['name'], '::'))),
            array_values(array_filter($all, static fn (array $shape): bool => str_contains($shape['name'], '::'))),
        ];
    }

    /**
     * The names of what a group holds, in their order.
     *
     * @param  list<Shape>  $group
     * @return string
     */
    private static function namesOf(array $group): string
    {
        $names = array_column($group, 'name');

        sort($names);

        return implode(' + ', $names);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write it once: a base class or a trait for classes that fill in the same steps, a method of the class that '
            .'owns the subject for the same work, with what differs given to it.';
    }

    /**
     * The shape of each method of the class that is long enough.
     *
     * @param  Class_|Trait_  $class
     * @return list<Shape>
     */
    private static function methodShapesOf(Class_|Trait_ $class): array
    {
        $shapes = [];

        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();

            if (in_array($name, self::LISTING_METHODS, true)) {
                continue;
            }

            $steps = AlikeCodeFinder::stepsOf($method->stmts ?? []);

            if (count($steps) >= self::METHOD_STEP_MINIMUM) {
                $shapes[] = [
                    'name' => "{$class->name}::{$name}",
                    'location' => (string) $method->getStartLine(),
                    'least' => self::METHOD_SHARE,
                    'steps' => $steps,
                ];
            }
        }

        return $shapes;
    }

    /**
     * The shape of the whole class, when it is long enough and does work of its own.
     *
     * @param  Class_|Trait_  $class
     * @return list<Shape>
     */
    private static function classShapeOf(Class_|Trait_ $class): array
    {
        $name = (string) $class->name;
        $doesWork = array_any($class->getMethods(), static fn (ClassMethod $method): bool => $method->name->toString() !== '__construct');
        $isListing = self::regexMatch(self::LISTING_CLASS, $name) === 1;
        $steps = $doesWork && ! $isListing ? AlikeCodeFinder::stepsOf($class->stmts) : [];

        if (count($steps) < self::CLASS_STEP_MINIMUM) {
            return [];
        }

        return [
            [
                'name' => $name,
                'location' => (string) $class->getStartLine(),
                'least' => self::CLASS_SHARE,
                'steps' => $steps,
            ],
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Two classes and two methods that differ in names alone are found; code of another shape is not.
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
                        'two cards that differ in names are found, and two methods in classes of another shape; a card that reads another way is not',
                        ['tests/Fixtures/SharedCode'],
                        ['BookCard + LampCard', 'BookShelf::widest + LampStore::heaviest'],
                    ),
                ];
            }
        };
    }
}
