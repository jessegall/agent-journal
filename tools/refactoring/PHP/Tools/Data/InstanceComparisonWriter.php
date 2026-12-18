<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Data\JournalResource;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\InstanceComparisonReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\NodeCopier;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what InstanceComparisonValidator finds: the compared class becomes an InstanceComparator whose equals() compares
 * what the code compared, and the code asks it. Left for a user are a comparison of one property among several, which
 * needs a question of its own name, one of two records, and one of a class whose equals() exists already. Run it with php tools/refactor instance-comparisons [--apply].
 */
final class InstanceComparisonWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeComparisons(...),
        ];
    }

    /**
     * Makes each comparison of two values of one class a call of the class's own equals() or doesNotEqual().
     */
    private function writeComparisons(CodebaseTree $tree): void
    {
        $families = new TypeFamilyIndex($tree);
        $types = new TreeValueTypeReader($tree, $families);
        $written = [];

        foreach ($tree->files(['===', '!==']) as $file) {
            foreach (InstanceComparisonReader::comparisonsIn($file->statements, $types->typeOf(...)) as $found) {
                $comparison = $found['comparison'];
                $name = $found['class'];
                $class = $tree->classDeclaration($name);

                if (! isset($written[$name])) {
                    if (! $class instanceof Class_ || ! self::canCompareItself(
                        $class,
                        $families,
                        $name,
                        $comparison->left,
                    )) {
                        continue;
                    }

                    self::writeEquals($tree, $name, $class, $comparison->left);

                    $written[$name] = true;
                }

                $method = $comparison instanceof Identical ? 'equals' : 'doesNotEqual';

                $file->replace($comparison, new MethodCall($found['left'], $method, [new Arg($found['right'])]));
            }
        }
    }

    /**
     * Whether what the code reads of both values is all that makes the class's values equal: what a method gives of it,
     * or its only property.
     */
    private static function canCompareItself(Class_ $class, TypeFamilyIndex $families, string $name, Expr $read): bool
    {
        $isRecord = $families->isBelow($name, Model::class) || $families->isBelow($name, JournalResource::class);
        $propertyCount = count($class->getProperties()) + count($class->getMethod('__construct')->params ?? []);
        $isWhole = $read instanceof MethodCall || $propertyCount === 1;

        return ! $isRecord && $isWhole && $class->getMethod('equals') === null;
    }

    /**
     * Makes the class an InstanceComparator that compares what the read gives of both values.
     */
    private static function writeEquals(CodebaseTree $tree, string $name, Class_ $class, Expr $read): void
    {
        $class->implements[] = new Name('InstanceComparator');

        array_unshift($class->stmts, new TraitUse([new Name('ComparesInstances')]));

        $class->stmts[] = self::equalsOf($read);

        $file = $tree->declaringFileOf($name);

        $file->importAll([InstanceComparator::class, ComparesInstances::class, Override::class]);

        $file->markChanged();
    }

    /**
     * The method that compares what the read gives of this value and of the other.
     */
    private static function equalsOf(Expr $read): ClassMethod
    {
        $other = new Variable('other');
        $isSame = new Identical(self::readOf($read, new Variable('this')), self::readOf($read, $other));
        $result = new BooleanAnd(new Instanceof_($other, new Name('self')), $isSame);

        $equals = new ClassMethod('equals', [
            'flags' => Class_::MODIFIER_PUBLIC,
            'params' => [
                new Param($other, null, new Name('InstanceComparator')),
            ],
            'returnType' => new Identifier('bool'),
            'stmts' => [
                new Return_($result),
            ],
            'attrGroups' => [
                new AttributeGroup([new Attribute(new Name('Override'))]),
            ],
        ]);

        $equals->setDocComment(new Doc("/**\n     * {@inheritDoc}\n     */"));

        return $equals;
    }

    /**
     * The same read of another object.
     */
    private static function readOf(Expr $read, Variable $object): Expr
    {
        $copy = NodeCopier::copyOf($read);

        if ($copy instanceof MethodCall || $copy instanceof PropertyFetch) {
            $copy->var = $object;
        }

        return $copy;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixture: a class whose values were compared by their key compares itself.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'two values compared by one method of both ask the class itself, in either direction',
                        new InstanceComparisonWriter(),
                        [
                            'tests/Fixtures/RefactorTools/InstanceComparisons/Desk.php',
                            'tests/Fixtures/RefactorTools/InstanceComparisons/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
