<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Tests\TestedSubjectsValidator;
use Tests\Architecture\Validators\Tests\TestNameValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what TestNameValidator finds: a test that names what it tests in a test attribute but is called
 * otherwise is renamed to that subject with Test (TaskWatchDeliveryTest testing StateEventDelivery becomes
 * StateEventDeliveryTest), or, when that name is taken, to the subject and its own words.
 */
final class TestNameRenamer extends RefactorTool
{
    private readonly string $root;

    // ----------[ Steps ]----------

    /**
     * Reads the project's root folder, where the renamed classes are moved.
     */
    public function __construct()
    {
        $this->root = dirname(__DIR__, 5);
    }

    /**
     * The one step: rename the misnamed tests.
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->renameTests(...),
        ];
    }

    /**
     * Renames each misnamed test after the class its attribute names.
     */
    private function renameTests(CodebaseTree $tree): void
    {
        $validator = new TestNameValidator();
        $moves = [];

        foreach ($validator->misnamed($this->factsOf($tree, $validator)) as $test) {
            $subject = self::subjectOf($tree, $test);

            if ($subject !== null) {
                $moves[$test] = self::renamedTest($tree, $test, $subject);
            }
        }

        if ($moves !== []) {
            new MoveClassesStep($moves, $this->root)($tree);
        }
    }

    /**
     * What the validator keeps from each test file of the tree, as the steps left it.
     *
     * @param  CodebaseTree  $tree
     * @param  TestNameValidator  $validator
     * @return array<string, list<array{class: string, name: string, file: string, subject: string}>>
     */
    private function factsOf(CodebaseTree $tree, TestNameValidator $validator): array
    {
        $facts = [];

        foreach ($tree->files('Test') as $file) {
            if (! str_ends_with($file->path, 'Test.php')) {
                continue;
            }

            $facts[$file->path] = $validator->collect(ParsedFile::fromCode($file->path, $file->committedCode()));
        }

        return $facts;
    }

    /**
     * The short name of the class the test's first attribute names: what it tests.
     */
    private static function subjectOf(CodebaseTree $tree, string $test): string|null
    {
        foreach ($tree->classDeclaration($test)?->attrGroups ?? [] as $group) {
            foreach ($group->attrs as $attribute) {
                $subject = self::subjectNamedBy($attribute);

                if ($subject !== null) {
                    return $subject;
                }
            }
        }

        return null;
    }

    /**
     * The short name of the class a test attribute names, or null for any other attribute.
     */
    private static function subjectNamedBy(Attribute $attribute): string|null
    {
        $attributeName = CodebaseTree::resolvedNameOf($attribute->name);
        $subject = $attribute->args[0]->value ?? null;

        if (! in_array($attributeName, TestedSubjectsValidator::testAttributes(), true)) {
            return null;
        }

        if (! $subject instanceof ClassConstFetch || ! $subject->class instanceof Name) {
            return null;
        }

        return ClassNameText::shortName(CodebaseTree::resolvedNameOf($subject->class));
    }

    /**
     * The test's new full name: the subject with Test, or the subject with the test's own words when that is taken.
     */
    private static function renamedTest(CodebaseTree $tree, string $test, string $subject): string
    {
        $namespace = ClassNameText::namespaceOf($test);
        $plain = "{$namespace}\\{$subject}Test";

        if ($tree->classDeclaration($plain) === null) {
            return $plain;
        }

        $distinctWords = substr(ClassNameText::shortName($test), 0, -strlen('Test'));

        return "{$namespace}\\{$subject}{$distinctWords}Test";
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, on the test names fixtures: a test named for its topic takes the name of the class it names, and
     * a well named test is left alone.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/RefactorTools/TestNamesAfterSubjects';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a test named for its topic is renamed after the class it names',
                        new TestNameRenamer(),
                        [
                            self::FIXTURES.'/OrderedDispatchTest.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a well named test is left alone',
                        new TestNameRenamer(),
                        [
                            self::FIXTURES.'/ReflectorTest.php',
                        ],
                    ),
                ];
            }
        };
    }
}
