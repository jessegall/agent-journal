<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\RelationConditionReader;
use Tests\Architecture\Support\ScopeMethodReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what RelationConditionValidator finds: each where of a relation on an enum case or an id becomes a scope of
 * the related model, named after the case (running) or the record (forStorage), written once, and the relation calls
 * it. Any other condition, or a name taken by another method, is listed. Run as
 * php tools/refactor relation-scopes scope-stubs relation-api [--apply].
 */
final class RelationScopeWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a relation.
     */
    private const array MENTIONS = [
        '->where(',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeScopes(...),
        ];
    }

    /**
     * Writes the scopes and calls them from every relation that chains a where.
     */
    private function writeScopes(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (RelationConditionReader::relationsIn($class) as $relation) {
                    foreach ($relation['conditions'] as $condition) {
                        self::replaceCondition($tree, $file, $relation, $condition);
                    }
                }
            }
        }
    }

    /**
     * Calls the related model's scope in place of the where, writing the scope when the model lacks it.
     */
    /**
     * @param  array{method: ClassMethod, related: string, conditions: list<MethodCall>}  $relation
     */
    private static function replaceCondition(CodebaseTree $tree, TreeFile $file, array $relation, MethodCall $condition): void
    {
        $related = $relation['related'];
        $isWhere = $condition->name instanceof Identifier && $condition->name->toString() === 'where';
        $scope = $isWhere ? RelationConditionReader::scopeOf($condition, $relation['method']) : null;
        $model = $tree->classDeclaration($related);
        $line = $condition->name->getStartLine();

        if (! $isWhere) {
            return;
        }

        if ($scope === null || ! $model instanceof Class_) {
            fwrite(STDERR, "by hand: {$file->path}:{$line}: no scope name follows from this condition\n");

            return;
        }

        $existing = $model->getMethod($scope['name']);

        if ($existing !== null && ! self::isSameScope($existing, $scope['column'])) {
            fwrite(STDERR, "by hand: {$file->path}:{$line}: {$related} has a method {$scope['name']} of its own\n");

            return;
        }

        if ($existing === null) {
            self::addScope($tree, $model, $related, $scope);
        }

        $arguments = $scope['parameterType'] !== '' ? [new Arg($scope['value'])] : [];

        $condition->name = new Identifier($scope['name']);
        $condition->args = $arguments;

        $file->markChanged();
    }

    /**
     * Whether the method is a scope that limits the same column.
     */
    private static function isSameScope(ClassMethod $method, string $column): bool
    {
        $only = count($method->stmts ?? []) === 1 ? $method->stmts[0] : null;
        $call = $only instanceof Expression ? $only->expr : null;
        $first = $call instanceof MethodCall ? ($call->args[0] ?? null) : null;

        return ScopeMethodReader::isMarkedScope($method) && $first instanceof Arg
            && $first->value instanceof String_ && $first->value->value === $column;
    }

    /**
     * Writes the scope on the related model.
     *
     * @param  array{name: string, column: string, operator: string, value: Expr, parameterType: string}  $scope
     */
    private static function addScope(CodebaseTree $tree, Class_ $model, string $related, array $scope): void
    {
        $query = new Variable('query');
        $parameters = [new Param($query, type: new Name('Builder'))];
        $limit = $scope['value'];
        $words = strtolower(trim((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $scope['name'])));
        $copiedLimit = self::freshCopyOf($limit);
        $column = str_replace('_', ' ', $scope['column']);
        $summary = "Limits the records to those whose {$column} is {$words}.";

        if ($limit instanceof Expr\ConstFetch) {
            $summary = "Limits the records to those marked {$words}.";
        }

        if ($scope['parameterType'] !== '') {
            $copiedLimit = new Variable(lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $scope['column'])))));

            $summary = str_starts_with($scope['name'], 'for')
                ? 'Limits the records to those of the '.substr($words, 4).'.'
                : "Limits the records to those with the {$column}.";

            $parameters[] = new Param($copiedLimit, type: self::typeNodeOf($scope['parameterType']));
        }

        $whereArguments = [new Arg(new String_($scope['column']))];

        if ($scope['operator'] !== '=') {
            $whereArguments[] = new Arg(new String_('!='));

            $summary = "Limits the records to those whose {$column} is not ".substr($words, 4).'.';
        }

        $whereArguments[] = new Arg($copiedLimit);

        $body = new Expression(new MethodCall($query, 'where', $whereArguments));

        $method = new ClassMethod(new Identifier($scope['name']), [
            'flags' => Modifiers::PROTECTED,
            'params' => $parameters,
            'returnType' => new Identifier('void'),
            'stmts' => [$body],
            'attrGroups' => [new AttributeGroup([new Attribute(new Name('Scope'))])],
        ]);

        $method->setDocComment(new Doc("/**\n     * {$summary}\n     *\n     * @param  Builder<self>  \$query\n     */"));

        $model->stmts[] = $method;

        $modelFile = $tree->declaringFileOf($related);

        $modelFile?->import(Scope::class);

        $modelFile?->import(Builder::class);

        if ($limit instanceof ClassConstFetch && $limit->class instanceof Name) {
            $modelFile?->import(CodebaseTree::resolvedNameOf($limit->class));
        }

        $modelFile?->markChanged();
    }

    /**
     * The node of a type as written: a built-in type or a class name.
     */
    private static function typeNodeOf(string $type): Identifier|Name
    {
        $isBuiltIn = in_array(strtolower($type), ['string', 'int', 'float', 'bool', 'array'], true);

        return $isBuiltIn ? new Identifier($type) : new Name($type);
    }

    /**
     * A copy of the value with no place in another file, so it prints where it is put: a case as Enum::Case, a
     * variable by its name.
     */
    private static function freshCopyOf(Expr $value): Expr
    {
        if ($value instanceof ClassConstFetch && $value->class instanceof Name && $value->name instanceof Identifier) {
            $class = CodebaseTree::resolvedNameOf($value->class);
            $short = substr($class, (int) strrpos($class, '\\') + 1);

            return new ClassConstFetch(new Name($short), $value->name->toString());
        }

        if ($value instanceof Variable && is_string($value->name)) {
            return new Variable($value->name);
        }

        if ($value instanceof Expr\ConstFetch) {
            return new Expr\ConstFetch(new Name($value->name->toString()));
        }

        return $value;
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a relation that chains where calls the related model\'s scopes, written when missing',
                        new RelationScopeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/RelationScopes/BookStatus.php',
                            'tests/Fixtures/RefactorTools/RelationScopes/Book.php',
                            'tests/Fixtures/RefactorTools/RelationScopes/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
