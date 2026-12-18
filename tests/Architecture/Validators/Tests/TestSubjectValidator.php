<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\Attributes\WalkerTest;
use App\Engine\Testing\EngineTestCase;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every test class names exactly one subject with a test attribute, and no two test classes name the same subject. The
 * automatic walker of the terminal menus, which tests many screens at once, names none and is marked #[WalkerTest]. Each
 * finding is "path<TAB>class<TAB>what is wrong".
 *
 * @phpstan-type TestClass array{path: string, class: string, attributes: list<string>, subject: string}
 *
 * @extends CodeValidator<TestClass>
 */
final readonly class TestSubjectValidator extends CodeValidator
{
    /**
     * The folder under tests that holds the fixtures of the rules and tools, which no project test is.
     */
    private const string FIXTURES_FOLDER = 'Fixtures';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-subjects:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...self::domainFolders('tests'),
            ...self::engineTestFolders(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach ($file->reflectors() as $reflector) {
            $isTestClass = $reflector->isClass()
                && ! $reflector->isAbstract()
                && ParsedFile::matchesType($reflector->name(), EngineTestCase::class);

            if ($isTestClass) {
                array_push($facts, ...self::factsOf($file, $reflector->shortName(), $reflector->name(), $relative));
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<TestClass>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = array_merge([], ...array_values($facts));
        $findings = [];
        $namers = [];

        foreach ($classes as $class) {
            $start = "{$class['path']}\t{$class['class']}\t";

            if ($class['attributes'] === []) {
                $findings[] = "{$start}names no subject; add one test attribute such as #[Tests(<Class>::class)]";
            }

            if (count($class['attributes']) > 1) {
                $findings[] = "{$start}names more than one subject";
            }

            if ($class['subject'] !== '') {
                $namers[$class['subject']][] = $class;
            }
        }

        foreach ($namers as $subject => $named) {
            if (count($named) > 1) {
                array_push($findings, ...self::sharedFindingsOf($subject, $named));
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name exactly one subject on each test class with a test attribute (#[ScriptTest(<path>)] for a shell '
            .'script, #[WalkerTest] for the menu walker), and merge test classes that name the same subject.';
    }

    /**
     * The test attributes a test class names its subject with, besides the walker's.
     *
     * @return list<string>
     */
    private static function subjectAttributes(): array
    {
        return [
            ...TestedSubjectsValidator::testAttributes(),
            ScriptTest::class,
            WalkerTest::class,
        ];
    }

    /**
     * The test folders of the engine and the app: every folder under tests but the fixtures.
     *
     * @return list<string>
     */
    private static function engineTestFolders(): array
    {
        $folders = self::pathsMatching(base_path('tests/*'));

        return array_values(array_filter($folders, self::isProjectTestFolder(...)));
    }

    /**
     * Whether the folder under tests holds tests of the project rather than fixtures.
     */
    private static function isProjectTestFolder(string $folder): bool
    {
        return basename($folder) !== self::FIXTURES_FOLDER;
    }

    /**
     * The fact of the test class: the test attributes it carries and the subject the first one names.
     *
     * @param  ParsedFile  $file
     * @param  string  $shortName
     * @param  string  $name
     * @param  string  $relative
     * @return list<TestClass>
     */
    private static function factsOf(ParsedFile $file, string $shortName, string $name, string $relative): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->name?->toString() === $shortName) {
                $facts[] = self::factOf($class, $name, $relative);
            }
        }

        return $facts;
    }

    /**
     * The fact of one test class node.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @param  string  $relative
     * @return TestClass
     */
    private static function factOf(Class_ $class, string $name, string $relative): array
    {
        $attributes = [];
        $subject = '';

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array($attribute->name->toString(), self::subjectAttributes(), true)) {
                    $attributes[] = $attribute->name->toString();

                    $subject = $subject ?: self::subjectOf($attribute)->getOrElse('');
                }
            }
        }

        return [
            'path' => $relative,
            'class' => $name,
            'attributes' => $attributes,
            'subject' => $subject,
        ];
    }

    /**
     * What the attribute names: a class or a script path; none for the walker.
     *
     * @param  Attribute  $attribute
     * @return Option<string>
     */
    private static function subjectOf(Attribute $attribute): Option
    {
        $value = $attribute->args[0]->value ?? null;

        if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
            return new Some($value->class->toString());
        }

        if ($value instanceof String_) {
            return new Some($value->value);
        }

        return None::create();
    }

    /**
     * One finding for each test class that shares its subject with another.
     *
     * @param  string  $subject
     * @param  list<TestClass>  $named
     * @return list<string>
     */
    private static function sharedFindingsOf(string $subject, array $named): array
    {
        $findings = [];

        foreach ($named as $class) {
            $findings[] = "{$class['path']}\t{$class['class']}\tshares its subject {$subject} with another test class";
        }

        return $findings;
    }

    // ----------[ Tests ]----------

    /**
     * A test class with no subject, one with two, and two with one subject are found; one naming a class, a script or
     * the walker is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/TestSubjects';

            /**
             * The namespace.
             */
            private const string NAMESPACE = 'Tests\\Fixtures\\TestSubjects\\';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $nameless = self::FIXTURES."/NamelessTest.php\t".self::NAMESPACE."NamelessTest\t"
                    .'names no subject; add one test attribute such as #[Tests(<Class>::class)]';

                $double = self::FIXTURES."/DoubleTest.php\t".self::NAMESPACE."DoubleTest\tnames more than one subject";

                $first = self::FIXTURES."/FirstSharedTest.php\t".self::NAMESPACE."FirstSharedTest\t"
                    .'shares its subject Illuminate\\Support\\Collection with another test class';

                $second = self::FIXTURES."/SecondSharedTest.php\t".self::NAMESPACE."SecondSharedTest\t"
                    .'shares its subject Illuminate\\Support\\Collection with another test class';

                return [
                    new FixtureCase(
                        'a test class without a subject, with two and sharing one are found',
                        [
                            self::FIXTURES,
                        ],
                        [
                            $double,
                            $first,
                            $nameless,
                            $second,
                        ],
                    ),
                ];
            }
        };
    }
}
