<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Tests\TestedSubjectsValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what TestedSubjectsValidator finds of a test's attribute: #[Tests(X::class)] or #[EngineTest(X::class)] on a
 * test class becomes the attribute of X's type, such as #[CommandTest(X::class)], with its import. A class that is no
 * concrete command, page, MCP tool, terminal menu, state or listener keeps its attribute. Takes no arguments.
 */
final class TypedTestAttributeWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeTypedAttributes(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Gives each test class named with a general test attribute the typed attribute of its subject.
     */
    private function writeTypedAttributes(CodebaseTree $tree): void
    {
        $mentions = [
            'Tests(',
            'EngineTest(',
        ];

        foreach ($tree->nodesOf(Class_::class, $mentions) as [$file, $class]) {
            foreach ($class->attrGroups as $group) {
                foreach ($group->attrs as $attribute) {
                    self::writeTypedAttribute($tree, $file, $attribute);
                }
            }
        }
    }

    /**
     * Puts the typed attribute of the subject in place of the general attribute, and imports it.
     */
    private static function writeTypedAttribute(CodebaseTree $tree, TreeFile $file, Attribute $attribute): void
    {
        $name = CodebaseTree::resolvedNameOf($attribute->name);
        $subject = $attribute->args[0]->value ?? null;
        $isGeneral = in_array($name, TestedSubjectsValidator::GENERAL_ATTRIBUTES, true);

        if (! $isGeneral || ! $subject instanceof ClassConstFetch || ! $subject->class instanceof Name) {
            return;
        }

        $subjectClass = CodebaseTree::resolvedNameOf($subject->class);

        foreach (self::typedAttributeOf($tree, $subjectClass) as $typed) {
            $short = ClassNameText::shortName($typed);

            $file->replace($attribute->name, new Name($short));

            $file->import($typed);
        }
    }

    /**
     * The test attribute of the class's type when it is a concrete command, page, MCP tool, terminal menu, state or
     * listener of the codebase; none for any other class.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $class
     * @return Option<string>
     */
    private static function typedAttributeOf(CodebaseTree $tree, string $class): Option
    {
        $declaration = $tree->classDeclaration($class);

        if (! $declaration instanceof Class_ || $declaration->isAbstract()) {
            return None::create();
        }

        $baseAttribute = self::baseAttributeOf($tree, $declaration);

        if ($baseAttribute->isDefined()) {
            return $baseAttribute;
        }

        if (self::isState($declaration)) {
            return new Some(TestedSubjectsValidator::STATE_TEST_ATTRIBUTE);
        }

        $file = $tree->declaringFileOf($class);
        $isListener = $file !== null && str_contains($file->path, TestedSubjectsValidator::LISTENER_FOLDER);

        if ($isListener) {
            return new Some(TestedSubjectsValidator::LISTENER_TEST_ATTRIBUTE);
        }

        return None::create();
    }

    /**
     * The test attribute of the base class the class extends, through its parents in the codebase; none when it
     * extends no subject's base class.
     *
     * @param  CodebaseTree  $tree
     * @param  Class_  $declaration
     * @return Option<string>
     */
    private static function baseAttributeOf(CodebaseTree $tree, Class_ $declaration): Option
    {
        if ($declaration->extends === null) {
            return None::create();
        }

        $parent = CodebaseTree::resolvedNameOf($declaration->extends);

        if (isset(TestedSubjectsValidator::BASE_ATTRIBUTES[$parent])) {
            return new Some(TestedSubjectsValidator::BASE_ATTRIBUTES[$parent]);
        }

        $parentDeclaration = $tree->classDeclaration($parent);

        if ($parentDeclaration instanceof Class_) {
            return self::baseAttributeOf($tree, $parentDeclaration);
        }

        return None::create();
    }

    /**
     * Whether the class carries the attribute that marks a state.
     */
    private static function isState(Class_ $declaration): bool
    {
        foreach ($declaration->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === TestedSubjectsValidator::STATE_ATTRIBUTE) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A command, a page and a state named with a general attribute take the attribute of their type; any other class
     * keeps it.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/RefactorTools/TypedTestAttributes';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A test names its subject with the attribute of the subject\'s type.',
                        new TypedTestAttributeWriter(),
                        [
                            self::FIXTURES.'/NoteCommand.php',
                            self::FIXTURES.'/NotePage.php',
                            self::FIXTURES.'/NoteState.php',
                            self::FIXTURES.'/NoteFormatter.php',
                            self::FIXTURES.'/NoteCommandTest.php',
                            self::FIXTURES.'/NotePageTest.php',
                            self::FIXTURES.'/NoteStateTest.php',
                            self::FIXTURES.'/NoteFormatterTest.php',
                        ],
                    ),
                ];
            }
        };
    }
}
