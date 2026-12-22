<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every query clause an Eloquent model writes by hand outside its scopes and relations: a where, an order, a when or a
 * join lives in a named scope, and the model's other methods chain scopes. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelClauseValidator extends CodeValidator
{
    /**
     * A query builder call that narrows or orders the rows: it belongs in a scope.
     */
    private const string CLAUSE = '/^(where(?!Key(Not)?\b)\w*|orWhere\w*|having\w*|orderBy\w*|latest|oldest|when|unless|join|leftJoin'
        .'|rightJoin|groupBy)$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-clauses:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return array_merge([], ...array_map(self::clauseFaultsOf(...), ModelClassReader::in($file)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name each hand-written clause of a model as a scope.';
    }

    /**
     * @param  Class_  $model
     * @return list<string>
     */
    private static function clauseFaultsOf(Class_ $model): array
    {
        $faults = [];

        foreach ($model->getMethods() as $method) {
            if (self::canWriteClauses($method)) {
                continue;
            }

            $calls = NodeIndex::findInstanceOf($method->stmts ?? [], CallLike::class);

            foreach ($calls as $call) {
                if (self::readsLoadedRecords($call, $model)) {
                    continue;
                }

                foreach (self::clauseOf($call) as $clause) {
                    $faults[] = "{$call->getStartLine()}\tmethod {$method->name} writes {$clause} by hand; name it as a scope";
                }
            }
        }

        return $faults;
    }

    /**
     * Whether a method may write clauses: a scope, or a relation that constrains what it relates.
     */
    private static function canWriteClauses(ClassMethod $method): bool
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

        return $returned instanceof Name && in_array($returned->getLast(), ModelClassReader::RELATION_TYPES, true);
    }

    /**
     * Whether the chain the call ends starts at records read already: a property of the model, or a method of its own
     * that gives a collection.
     */
    private static function readsLoadedRecords(CallLike $call, Class_ $model): bool
    {
        $start = $call;

        while (
            $start instanceof MethodCall
            && ($start->var instanceof MethodCall || $start->var instanceof PropertyFetch)
        ) {
            $start = $start->var;
        }

        if ($start instanceof PropertyFetch) {
            return $start->var instanceof Variable && $start->var->name === 'this';
        }

        $isInstanceCall = $start instanceof MethodCall && $start->var instanceof Variable && $start->var->name === 'this'
            && $start->name instanceof Identifier;

        $returned = $isInstanceCall ? $model->getMethod($start->name->toString())?->returnType : null;

        return $returned instanceof Name && $returned->getLast() === 'Collection';
    }

    /**
     * The name of the query clause a node calls: any clause on a builder, or a where or orderBy a model class is called
     * with statically, so a factory such as SkillRevisionConflict::latest() is no clause.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private static function clauseOf(Node $node): Option
    {
        if (! $node instanceof MethodCall && ! $node instanceof StaticCall || ! $node->name instanceof Identifier) {
            return None::create();
        }

        $name = $node->name->toString();

        $isClause = self::regexMatch(self::CLAUSE, $name) === 1
            && (! $node instanceof StaticCall || self::regexMatch('/^(where|orderBy)/', $name) === 1);

        if ($isClause) {
            return new Some($name);
        }

        return None::create();
    }

    // ----------[ Tests ]----------

    /**
     * A model writes a query clause (a where, an order, a when, a join) only inside a named scope or a relation; its other
     * methods chain scopes and end the query. ModelClauseValidator lists every other.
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
                    new FixtureCase('every model writes its clauses only in scopes and relations', ['tests/Fixtures/ModelClauses/WhereOutsideAScope.php'], [
                        '20	method hasOpenOnes writes where by hand; name it as a scope',
                    ]),
                    new FixtureCase('a clause outside a scope is listed and the scope is not', ['tests/Fixtures/ModelClauses/WhereOutsideAScope.php'], [
                        '20	method hasOpenOnes writes where by hand; name it as a scope',
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Name each clause as a scope under Scopes and chain it: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/ModelClauses/WhereOutsideAScope.php';

            public function test_every_model_writes_its_clauses_only_in_scopes_and_relations(): void
            {
                $output = $this->validateOutput(...self::modelPaths());

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_a_clause_outside_a_scope_is_listed_and_the_scope_is_not(): void
            {
                $output = $this->validateOutput(self::FIXTURE);

                $this->assertStringContainsString(self::FIXTURE.':20', $output);
                $this->assertStringNotContainsString(self::FIXTURE.':31', $output);
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                return self::validatorFaults(ModelClauseValidator::class, ...$paths);
            }
        };
    }
}
