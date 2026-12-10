<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ModelClasses;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every query clause an Eloquent model writes by hand outside its scopes and relations: a where, an order, a when or a
 * join lives in a named scope, and the model's other methods chain scopes. Each fault is "line<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelClauseValidator extends ArchitectureValidator
{
    /**
     * A query builder call that narrows or orders the rows: it belongs in a scope.
     */
    private const string CLAUSE = '/^(where(?!Key(Not)?\b)\w*|orWhere\w*|having\w*|orderBy\w*|latest|oldest|when|unless|join|leftJoin'
        .'|rightJoin|groupBy)$/';

    public function key(): string
    {
        return 'model-clauses:1';
    }

    public function collect(ParsedFile $file): array
    {
        return array_merge([], ...array_map(self::clauseFaultsOf(...), ModelClasses::in($file)));
    }

    public function message(): string
    {
        return 'Name each hand-written clause of a model as a scope.';
    }

    /**
     * @return list<string>
     */
    private static function clauseFaultsOf(Class_ $model): array
    {
        $faults = [];

        foreach ($model->getMethods() as $method) {
            if (self::mayWriteClauses($method)) {
                continue;
            }

            foreach (NodeIndex::find($method->stmts ?? [], self::isClauseCall(...)) as $call) {
                $faults[] = "{$call->getStartLine()}\tmethod {$method->name} writes {$call->name} by hand; name it as a scope";
            }
        }

        return $faults;
    }

    /**
     * Whether a method may write clauses: a scope, or a relation that constrains what it relates.
     */
    private static function mayWriteClauses(ClassMethod $method): bool
    {
        if (str_starts_with($method->name->toString(), 'scope')) {
            return true;
        }

        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Scope') {
                    return true;
                }
            }
        }

        $returned = $method->returnType;

        return $returned instanceof Name && in_array($returned->getLast(), ModelClasses::RELATION_TYPES, true);
    }

    /**
     * Whether a node calls a query clause: any clause on a builder, or a where or orderBy a model class is called with
     * statically, so a factory such as SkillRevisionConflict::latest() is no clause.
     */
    private static function isClauseCall(Node $node): bool
    {
        if (! ($node instanceof MethodCall || $node instanceof StaticCall) || ! $node->name instanceof Identifier) {
            return false;
        }

        $name = $node->name->toString();

        if ($node instanceof StaticCall) {
            return self::regexMatch(self::CLAUSE, $name) === 1 && self::regexMatch('/^(where|orderBy)/', $name) === 1;
        }

        return self::regexMatch(self::CLAUSE, $name) === 1;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('every model writes its clauses only in scopes and relations', ['tests/Fixtures/ModelClauses/WhereOutsideAScope.php'], ['20	method hasOpenOnes writes where by hand; name it as a scope']), new FixtureCase('a clause outside a scope is listed and the scope is not', ['tests/Fixtures/ModelClauses/WhereOutsideAScope.php'], ['20	method hasOpenOnes writes where by hand; name it as a scope'])];
    }
}
