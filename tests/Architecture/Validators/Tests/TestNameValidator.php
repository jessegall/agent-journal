<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\Names\TestNameRenamer;

/**
 * A test class that names its subject with a test attribute, such as #[CommandTest] or #[Tests], is called after it:
 * the subject's short name and Test, or, when another test of the folder already has that name, the subject's name
 * with the test's own words.
 *
 * @phpstan-type TestFact array{class: string, name: string, file: string, subject: string}
 *
 * @extends CodeValidator<TestFact>
 */
final readonly class TestNameValidator extends CodeValidator
{
    /**
     * The test suffix.
     */
    private const string TEST_SUFFIX = 'Test';

    /**
     * The words that say what kind of class a subject is, which its test's name may leave out: CreateTaskTest tests
     * CreateTaskCommand.
     */
    private const array ROLE_WORDS = [
        'Command',
        'Data',
    ];

    // ----------[ Rule ]----------

    /**
     * The key of the rule's cached facts.
     */
    #[Override]
    public function key(): string
    {
        return 'test-names:3';
    }

    /**
     * The folders that hold tests.
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('tests'),
            base_path('domain'),
        ];
    }

    /**
     * Each test class of the file with the short name of the class its attribute names, or none.
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, self::TEST_SUFFIX.'.php')) {
            return [];
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $facts[] = [
                'class' => $class->namespacedName->toString(),
                'name' => $class->namespacedName->getLast(),
                'file' => basename($file->path, '.php'),
                'subject' => self::subjectOf($class),
            ];
        }

        return $facts;
    }

    /**
     * The test classes named for something other than what they test, each by its file from the project.
     *
     * @param  array<string, list<TestFact>>  $facts
     * @return array<string, string>
     */
    public function misnamed(array $facts): array
    {
        $taken = self::namesByFolder($facts);
        $misnamed = [];

        foreach ($facts as $path => $tests) {
            foreach ($tests as $test) {
                if ($this->isMisnamed($test, $taken[dirname($path)])) {
                    $misnamed[str_replace(base_path().'/', '', $path)] = $test['class'];
                }
            }
        }

        asort($misnamed);

        return $misnamed;
    }

    /**
     * Each misnamed test as its file and class.
     *
     * @param  array<string, list<TestFact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $lines = [];

        foreach ($this->misnamed($facts) as $file => $class) {
            $lines[] = "{$file}: {$class}";
        }

        return $lines;
    }

    /**
     * How to fix the findings.
     */
    #[Override]
    public function message(): string
    {
        return 'Rename each after what it tests: php tools/refactor test-names-after-subjects --apply';
    }

    /**
     * The short name of the class the test's test attribute names, or an empty string.
     */
    private static function subjectOf(Class_ $class): string
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $subject = self::subjectNamedBy($attribute);

                if ($subject !== '') {
                    return $subject;
                }
            }
        }

        return '';
    }

    /**
     * The short name of the class the attribute names when it is a test attribute, else an empty string.
     */
    private static function subjectNamedBy(Attribute $attribute): string
    {
        $attributeName = $attribute->name->toString();
        $value = $attribute->args[0]->value ?? null;

        if (! in_array($attributeName, TestedSubjectsValidator::testAttributes(), true)) {
            return '';
        }

        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Name) {
            return '';
        }

        return $value->class->getLast();
    }

    /**
     * The names of the test classes of each folder.
     *
     * @param  array<string, list<TestFact>>  $facts
     * @return array<string, list<string>>
     */
    private static function namesByFolder(array $facts): array
    {
        $names = [];

        foreach ($facts as $path => $tests) {
            $names[dirname($path)] ??= [];

            foreach ($tests as $test) {
                $names[dirname($path)][] = $test['name'];
            }
        }

        return $names;
    }

    /**
     * Whether a test that names its subject is called otherwise, or its file is.
     *
     * @param  TestFact  $test
     * @param  list<string>  $folderNames  the test class names of its folder
     * @return bool
     */
    private function isMisnamed(array $test, array $folderNames): bool
    {
        if ($test['subject'] === '') {
            return false;
        }

        $plain = $test['subject'].self::TEST_SUFFIX;

        if ($test['file'] !== $test['name']) {
            return true;
        }

        if ($test['name'] === $plain || in_array($test['name'], self::namesWithoutRoleOf($test['subject']), true)) {
            return false;
        }

        $startsWithSubject = str_starts_with($test['name'], $test['subject']);
        $hasDistinctWords = $startsWithSubject && str_ends_with($test['name'], self::TEST_SUFFIX);

        return ! $hasDistinctWords || ! in_array($plain, $folderNames, true);
    }

    /**
     * The test names of a subject without its role word, such as CreateTaskTest for CreateTaskCommand.
     *
     * @param  string  $subject
     * @return list<string>
     */
    private static function namesWithoutRoleOf(string $subject): array
    {
        $names = [];

        foreach (self::ROLE_WORDS as $role) {
            if (str_ends_with($subject, $role) && $subject !== $role) {
                $names[] = substr($subject, 0, -strlen($role)).self::TEST_SUFFIX;
            }
        }

        return $names;
    }

    // ----------[ Tests ]----------

    /**
     * A test is called after the class it names, or the class with its own words when that name is taken.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/TestNames';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $expected = [
                    self::FIXTURES.'/OrderedDispatchTest.php: Tests\Fixtures\TestNames\OrderedDispatchTest',
                    self::FIXTURES.'/PostMessageTest.php: Tests\Fixtures\TestNames\PostMessageTest',
                ];

                $name = 'a test named for something else is listed and a well named one passes';

                return [
                    new FixtureCase($name, [self::FIXTURES], $expected),
                ];
            }

            /**
             * Every test of the project is called after what it tests.
             */
            public function test_every_test_of_the_project_is_named_after_what_it_tests(): void
            {
                $this->assertNoResults(
                    $this->misnamedIn(self::foldersWithTests()),
                    CodeValidatorRegistry::messageOf(TestNameValidator::class),
                );
            }

            /**
             * The tool renames each fixture's class after its subject; the tree still holds the old file name, which is
             * all the rule then finds.
             */
            public function test_the_tool_renames_the_fixture_classes(): void
            {
                $tool = new TestNameRenamer();
                $found = self::findingsAfterTool($tool, TestNameValidator::class, [self::FIXTURES]);

                $this->assertSame([
                    self::FIXTURES.'/OrderedDispatchTest.php: Tests\\Fixtures\\TestNames\\ReflectorOrderedDispatchTest',
                    self::FIXTURES.'/PostMessageTest.php: Tests\\Fixtures\\TestNames\\TaskShowPagePostMessageTest',
                ], $found);
            }

            /**
             * The misnamed test classes of the folders, each by its file.
             *
             * @param  list<string>  $folders
             * @return array<string, string>
             */
            private function misnamedIn(array $folders): array
            {
                $validator = new TestNameValidator();

                return $validator->misnamed(CodeValidatorRegistry::findingsByFile(TestNameValidator::class, $folders));
            }

            /**
             * The test folders of the project and its domains, without fixtures and support code.
             *
             * @return list<string>
             */
            private static function foldersWithTests(): array
            {
                $coreFolders = DomainFileReader::foldersMatching(base_path('tests/*'));
                $domainFolders = DomainFileReader::foldersMatching(base_path('domain/*/tests/*'));

                $folders = [
                    ...$coreFolders,
                    ...$domainFolders,
                ];

                return array_values(array_filter($folders, self::holdsTests(...)));
            }

            /**
             * Whether the folder holds tests of the project rather than fixtures or support code.
             */
            private static function holdsTests(string $folder): bool
            {
                return ! in_array(basename($folder), ['Fixtures', 'Support'], true);
            }
        };
    }
}
