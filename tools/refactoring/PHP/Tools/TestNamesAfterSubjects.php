<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Deprecated\Drivers\Contracts\DriverAdapterRegistry;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\EntryPoints\RouteEntryList;
use Tests\Architecture\Validators\Tests\TestNameValidator;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what TestNameValidator finds: a test that names what it tests in its attribute but is called otherwise is renamed
 * to that subject with Test (TaskWatchDeliveryTest testing StateEventDelivery becomes StateEventDeliveryTest), or,
 * when that name is taken, to the subject followed by its own words (StateEventDeliveryTaskWatchTest).
 */
final class TestNamesAfterSubjects extends RefactorTool
{
    private readonly string $root;

    // ----------[ Steps ]----------

    public function __construct(private readonly RouteEntryList $entries, private readonly DriverAdapterRegistry $adapters)
    {
        $this->root = dirname(__DIR__, 4);
    }

    protected function steps(): array
    {
        return [$this->renameTests(...)];
    }

    private function renameTests(CodebaseTree $tree): void
    {
        $validator = TestNameValidator::forEntries($this->entries, $this->adapters);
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
     * @return array<string, list<array{class: string, name: string, file: string, entries: list<array{kind: string, key: string, name: string}>, machinery: list<string>}>>
     */
    private function factsOf(CodebaseTree $tree, TestNameValidator $validator): array
    {
        $facts = [];

        foreach ($tree->files('Entries\\Attributes') as $file) {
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
            $subject = $group->attrs[0]->args[0]->value ?? null;

            if ($subject instanceof ClassConstFetch && $subject->class instanceof Name) {
                return ClassNameText::shortName(CodebaseTree::resolvedNameOf($subject->class));
            }
        }

        return null;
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

        $ownWords = substr(ClassNameText::shortName($test), 0, -strlen('Test'));

        return "{$namespace}\\{$subject}{$ownWords}Test";
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, on the test names fixtures: a machinery test named for its topic takes its engine class's name, and
     * a well named test is left alone.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            use RefreshHookDatabase;

            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a machinery test named for its topic is renamed after its engine class',
                        $this->tool(),
                        ['tests/Deprecated/Fixtures/RefactorTools/TestNamesAfterSubjects/OrderedDispatchTest.php'],
                    ),
                    new ToolFixtureCase(
                        'a well named test is left alone',
                        $this->tool(),
                        ['tests/Deprecated/Fixtures/RefactorTools/TestNamesAfterSubjects/CommandBusOrderTest.php'],
                    ),
                ];
            }

            private function tool(): TestNamesAfterSubjects
            {
                return new TestNamesAfterSubjects(
                    $this->app->make(RouteEntryList::class),
                    $this->app->make(DriverAdapterRegistry::class),
                );
            }
        };
    }
}
