<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * A refactor step that asks the tree for every file, with no words and no test of the cached tree, so it copies and
 * reads the whole codebase; or that asks again for files it already read by the same words. Each finding is
 * "path:line<TAB>Class::method" and what it does.
 *
 * @extends CodeValidator<string>
 */
final readonly class WholeCodebaseReadValidator extends CodeValidator
{
    /**
     * The tree's reads that take the words of what a step looks for.
     */
    private const array TREE_READS = [
        'files' => 0,
        'nodesOf' => 1,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'whole-codebase-reads:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('tools/refactoring/PHP'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $trees = self::treePropertiesOf($class);
            $readWords = [];

            foreach ($class->getMethods() as $method) {
                if (self::readsEveryFileOnPurpose($method)) {
                    continue;
                }

                $methodTrees = [
                    ...$trees,
                    ...self::treeParametersOf($method),
                ];

                $methodName = "{$class->namespacedName}::{$method->name}";

                foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
                    $wordsPosition = self::wordsPositionOf($call, $methodTrees);

                    if ($wordsPosition === null) {
                        continue;
                    }

                    $location = "{$path}:{$call->getStartLine()}\t{$methodName}";
                    $words = $call->args[$wordsPosition] ?? null;

                    if (! $words instanceof Arg && ! self::hasTreeTest($call, $wordsPosition)) {
                        $findings[] = "{$location} reads every file of the codebase";

                        continue;
                    }

                    $wordsKey = $words instanceof Arg ? self::wordsKeyOf($words) : null;

                    if ($wordsKey === null) {
                        continue;
                    }

                    $key = self::readNameOf($call).":{$wordsKey}";

                    if (isset($readWords[$key])) {
                        $findings[] = "{$location} reads the same files again";
                    }

                    $readWords[$key] = true;
                }
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A refactor step names what it looks for: $tree->files([\'Option\']) or a test of the cached tree, and reads '
            .'a node and what it changes in one pass. A step that truly needs every file carries '
            .'#[AllowsEveryFile(\'<why>\')]. See "A tool reuses what the tools already have" in .ai/guidelines/refactoring.md.';
    }

    /**
     * The place of the words argument when the call is one of the tree's reads on a tree, or null for any other call.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $trees  the variables and properties that hold the tree
     * @return int|null
     */
    private static function wordsPositionOf(MethodCall $call, array $trees): int|null
    {
        if (! $call->name instanceof Identifier || ! in_array(self::receiverOf($call->var), $trees, true)) {
            return null;
        }

        return self::TREE_READS[$call->name->toString()] ?? null;
    }

    /**
     * The name of the tree's read the call makes.
     */
    private static function readNameOf(MethodCall $call): string
    {
        if ($call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }

    /**
     * Whether the call passes a test of the cached tree after the words, such as files(null, $holds).
     */
    private static function hasTreeTest(MethodCall $call, int $wordsPosition): bool
    {
        return isset($call->args[$wordsPosition + 1]);
    }

    /**
     * The words as one text when they are written out, or null when they are worked out.
     */
    private static function wordsKeyOf(Arg|null $words): string|null
    {
        $value = $words?->value;

        if ($value instanceof String_) {
            return $value->value;
        }

        if (! $value instanceof Array_) {
            return null;
        }

        $texts = array_map(self::textOf(...), $value->items);

        if (in_array(null, $texts, true)) {
            return null;
        }

        return implode('|', $texts);
    }

    /**
     * The text of an item written out as a string, or null.
     */
    private static function textOf(ArrayItem|null $item): string|null
    {
        if ($item?->value instanceof String_) {
            return $item->value->value;
        }

        return null;
    }

    /**
     * The name a call is made on: "$name" for a variable, "->name" for a property of the class.
     */
    private static function receiverOf(Expr $receiver): string|null
    {
        if ($receiver instanceof Variable && is_string($receiver->name)) {
            return "\${$receiver->name}";
        }

        if ($receiver instanceof PropertyFetch && $receiver->name instanceof Identifier) {
            return "->{$receiver->name}";
        }

        return null;
    }

    /**
     * The method's parameters that take the tree.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function treeParametersOf(ClassMethod $method): array
    {
        $names = [];

        foreach ($method->params as $parameter) {
            if (self::isTree($parameter->type) && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = "\${$parameter->var->name}";
            }
        }

        return $names;
    }

    /**
     * The class's properties, promoted ones included, that hold the tree.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function treePropertiesOf(Class_ $class): array
    {
        $names = [];

        foreach ($class->getProperties() as $property) {
            foreach (self::isTree($property->type) ? $property->props : [] as $declared) {
                $names[] = "->{$declared->name}";
            }
        }

        $constructor = $class->getMethod('__construct');

        foreach ($constructor === null ? [] : $constructor->params as $parameter) {
            if ($parameter->flags !== 0 && self::isTree($parameter->type) && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = "->{$parameter->var->name}";
            }
        }

        return $names;
    }

    /**
     * Whether the type is the codebase tree.
     */
    private static function isTree(mixed $type): bool
    {
        return $type instanceof Name && $type->getAttribute('resolvedName', $type)->toString() === CodebaseTree::class;
    }

    /**
     * Whether the method says why it reads every file.
     */
    private static function readsEveryFileOnPurpose(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getAttribute('resolvedName', $attribute->name)->toString() === AllowsEveryFile::class) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A read with no words and no tree test is found, and a second read by the same words; a read by words, a read of
     * one file's nodes and a step that says why it reads every file are not.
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
                        'a read of every file and a second read by the same words are found; reads by words and a marked step are not',
                        [
                            'tests/Fixtures/WholeCodebaseReads/ReadingTool.php',
                        ],
                        [
                            "tests/Fixtures/WholeCodebaseReads/ReadingTool.php:16\tTests\\Fixtures\\WholeCodebaseReads\\ReadingTool::readsEverything reads every file of the codebase",
                            "tests/Fixtures/WholeCodebaseReads/ReadingTool.php:20\tTests\\Fixtures\\WholeCodebaseReads\\ReadingTool::readsEverything reads every file of the codebase",
                            "tests/Fixtures/WholeCodebaseReads/ReadingTool.php:42\tTests\\Fixtures\\WholeCodebaseReads\\ReadingTool::readsTheSameFilesAgain reads the same files again",
                        ],
                    ),
                ];
            }
        };
    }
}
