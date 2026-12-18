<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\DomainModel;
use App\Engine\Reflection\ReflectedProperty;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Optional;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Reads how the methods of a model take the Data they are given.
 */
final readonly class GivenDataReader
{
    /**
     * The methods of the file's models that take a Data, each with the name of that parameter and its class.
     *
     * @param  array<Node>  $statements
     * @return list<array{method: ClassMethod, variable: string, data: class-string}>
     */
    public static function methodsIn(array $statements): array
    {
        $methods = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            foreach (self::isModel($class) ? $class->getMethods() : [] as $method) {
                $methods = [
                    ...$methods,
                    ...self::dataOf($method),
                ];
            }
        }

        return $methods;
    }

    /**
     * The statements of the method that only set one value of the Data on the column of its name, when together they set
     * every value of the Data; none when they leave one out.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @param  class-string  $data
     * @return list<Stmt>
     */
    public static function plainSetsOf(ClassMethod $method, string $variable, string $data): array
    {
        $sets = self::bodySetsOf($method, $variable);
        $names = self::propertiesOf($data);
        $isComplete = $names !== [] && array_diff($names, array_keys($sets)) === [];

        if ($isComplete) {
            return array_values($sets);
        }

        return [];
    }

    /**
     * Each value of the Data the method sets on the column of its name by hand, anywhere in its body, with the line of
     * the set: $shelf->title = $data->title. A value worked out from it, such as Status::from($data->status), is no such
     * set.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @return list<array{line: int, value: string}>
     */
    public static function handSetsOf(ClassMethod $method, string $variable): array
    {
        $sets = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $value = self::valueSetBy($assign, $variable);

            if ($value !== null) {
                $sets[] = [
                    'line' => $assign->getStartLine(),
                    'value' => $value,
                ];
            }
        }

        return $sets;
    }

    /**
     * The statements of the method that set a value of the Data on the column of its name by hand, each with the object
     * it sets and the value, in the lists of statements they stand in.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @return list<array{statement: Expression, target: Expr, value: string}>
     */
    public static function handSetStatementsOf(ClassMethod $method, string $variable): array
    {
        $sets = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expression::class) as $statement) {
            $assign = $statement->expr;
            $value = $assign instanceof Assign ? self::valueSetBy($assign, $variable) : null;

            if ($value !== null && $assign->var instanceof PropertyFetch) {
                $sets[] = [
                    'statement' => $statement,
                    'target' => $assign->var->var,
                    'value' => $value,
                ];
            }
        }

        return $sets;
    }

    /**
     * The sets of the method's body that one fillFromData takes the place of, and the statement it stands before: when
     * the method calls none yet, and sets the column of every value of the Data on one model, some by hand and the others
     * worked out, at once or when the value was given. Null when one call cannot take their place.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @param  class-string  $data
     * @return array{before: Stmt, sets: non-empty-list<Stmt>}|null
     */
    public static function fillableSetsOf(ClassMethod $method, string $variable, string $data): array|null
    {
        $hasCall = NodeIndex::findFirst($method->stmts ?? [], ModelStepReader::takesData(...)) !== null;
        $sets = self::bodySetsOf($method, $variable);
        $columns = self::columnsOf($data);
        $setColumns = [];
        $models = [];
        $before = null;

        foreach ($method->stmts ?? [] as $statement) {
            $set = self::columnSetBy($statement);
            $isDataColumn = $set !== null && in_array($set['column'], $columns, true);

            if ($isDataColumn) {
                $before ??= $statement;

                $setColumns[] = $set['column'];

                $models[] = $set['model'];
            }
        }

        $isFillable = ! $hasCall
            && $sets !== []
            && $before !== null
            && array_diff($columns, $setColumns) === []
            && count(array_unique($models)) === 1;

        if (! $isFillable) {
            return null;
        }

        return [
            'before' => $before,
            'sets' => array_values($sets),
        ];
    }

    /**
     * The first fillFromData of the method that stands after columns set on the same object, with those sets; null when it
     * comes first or the method has none.
     *
     * @param  ClassMethod  $method
     * @return array{call: Expression, sets: non-empty-list<Expression>}|null
     */
    public static function lateCallIn(ClassMethod $method): array|null
    {
        $sets = [];

        foreach ($method->stmts ?? [] as $statement) {
            $expression = $statement instanceof Expression ? $statement->expr : null;

            if ($expression instanceof Assign && $expression->var instanceof PropertyFetch) {
                $sets[self::variableNameOf($expression->var->var)][] = $statement;
            }

            if ($expression instanceof MethodCall && ModelStepReader::takesData($expression)) {
                $setsOnModel = $sets[self::variableNameOf($expression->var)] ?? [];

                if ($setsOnModel === []) {
                    return null;
                }

                return [
                    'call' => $statement,
                    'sets' => $setsOnModel,
                ];
            }
        }

        return null;
    }

    /**
     * The columns the Data sets: the names of the properties its class declares itself.
     *
     * @param  class-string  $data
     * @return list<string>
     */
    public static function columnsOf(string $data): array
    {
        $declared = ParsedFile::reflectionOf($data)->declaredProperties();

        return array_map(static fn (ReflectedProperty $property): string => Str::snake($property->name()), $declared);
    }

    /**
     * The name of the model in a plain set, such as $task in $task->title = $data->title.
     */
    public static function modelSetBy(Stmt $statement): string
    {
        $set = $statement instanceof If_ ? $statement->stmts[0] : $statement;
        $isSet = $set instanceof Expression && $set->expr instanceof Assign && $set->expr->var instanceof PropertyFetch;

        if ($isSet) {
            return self::variableNameOf($set->expr->var->var);
        }

        return '';
    }

    /**
     * The value of the Data the node reads, such as title in $data->title; null for any other node.
     */
    public static function valueReadBy(Node $node, string $variable): string|null
    {
        $isRead = $node instanceof PropertyFetch
            && $node->var instanceof Variable
            && $node->var->name === $variable
            && $node->name instanceof Identifier;

        if ($isRead) {
            return $node->name->toString();
        }

        return null;
    }

    /**
     * The value of the Data the node asks about being left out; null for any other node.
     */
    public static function valueTestedOptional(Node $node, string $variable): string|null
    {
        $isQuestion = $node instanceof Instanceof_
            && $node->class instanceof Name
            && CodebaseTree::resolvedNameOf($node->class) === Optional::class;

        if ($isQuestion) {
            return self::valueReadBy($node->expr, $variable);
        }

        return null;
    }

    /**
     * The sets of the method's body that each set one value of the Data on the column of its name, at once or when it
     * was given, by the value.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @return array<string, Stmt>
     */
    private static function bodySetsOf(ClassMethod $method, string $variable): array
    {
        $sets = [];

        foreach ($method->stmts ?? [] as $statement) {
            $property = self::propertySetBy($statement, $variable);

            if ($property !== null) {
                $sets[$property] = $statement;
            }
        }

        return $sets;
    }

    /**
     * The names of the properties the Data class declares itself.
     *
     * @param  class-string  $data
     * @return list<string>
     */
    private static function propertiesOf(string $data): array
    {
        $declared = ParsedFile::reflectionOf($data)->declaredProperties();

        return array_map(static fn (ReflectedProperty $property): string => $property->name(), $declared);
    }

    /**
     * The value of the Data a statement sets on the column of its name, at once or when it was given; null for any other
     * statement.
     */
    private static function propertySetBy(Stmt $statement, string $variable): string|null
    {
        if ($statement instanceof If_) {
            return self::propertySetWhenGiven($statement, $variable);
        }

        $set = $statement instanceof Expression && $statement->expr instanceof Assign ? $statement->expr : null;

        if ($set === null) {
            return null;
        }

        return self::valueSetBy($set, $variable);
    }

    /**
     * The value of the Data an assignment sets on the column of its name, as it was given; null for any other.
     */
    private static function valueSetBy(Assign $set, string $variable): string|null
    {
        if (! $set->var instanceof PropertyFetch || ! $set->var->name instanceof Identifier) {
            return null;
        }

        $property = self::valueReadBy($set->expr, $variable);

        if ($property !== null && Str::snake($property) === $set->var->name->toString()) {
            return $property;
        }

        return null;
    }

    /**
     * The model and the column a statement of the body sets, with any value: at once, or alone behind a check that a
     * value of the Data was given. Null for any other statement.
     *
     * @param  Stmt  $statement
     * @return array{model: string, column: string}|null
     */
    private static function columnSetBy(Stmt $statement): array|null
    {
        $isGuarded = $statement instanceof If_
            && $statement->cond instanceof BooleanNot
            && $statement->cond->expr instanceof Instanceof_
            && count($statement->stmts) === 1
            && $statement->elseifs === []
            && $statement->else === null;

        $inner = $isGuarded ? $statement->stmts[0] : $statement;
        $set = $inner instanceof Expression && $inner->expr instanceof Assign ? $inner->expr : null;
        $target = $set?->var;

        if (! $target instanceof PropertyFetch || ! $target->name instanceof Identifier) {
            return null;
        }

        return [
            'model' => self::variableNameOf($target->var),
            'column' => $target->name->toString(),
        ];
    }

    /**
     * The value an if sets when it was not left out; null for an if that does more.
     */
    private static function propertySetWhenGiven(If_ $statement, string $variable): string|null
    {
        $isPlain = $statement->cond instanceof BooleanNot
            && count($statement->stmts) === 1
            && $statement->elseifs === []
            && $statement->else === null;

        if (! $isPlain) {
            return null;
        }

        $tested = self::valueTestedOptional($statement->cond->expr, $variable);
        $set = self::propertySetBy($statement->stmts[0], $variable);

        if ($tested === $set) {
            return $set;
        }

        return null;
    }

    /**
     * The method with each of its parameters that is a Data.
     *
     * @param  ClassMethod  $method
     * @return list<array{method: ClassMethod, variable: string, data: class-string}>
     */
    private static function dataOf(ClassMethod $method): array
    {
        $taken = [];

        foreach ($method->params as $parameter) {
            $type = $parameter->type instanceof Name ? CodebaseTree::resolvedNameOf($parameter->type) : '';

            if ($type === '' || ! ParsedFile::isLoadable($type)) {
                continue;
            }

            if (ParsedFile::matchesType($type, BaseData::class)) {
                $taken[] = [
                    'method' => $method,
                    'variable' => self::variableNameOf($parameter->var),
                    'data' => $type,
                ];
            }
        }

        return $taken;
    }

    /**
     * The name of the variable; empty for any other expression.
     */
    private static function variableNameOf(Expr $expression): string
    {
        if ($expression instanceof Variable && is_string($expression->name)) {
            return $expression->name;
        }

        return '';
    }

    /**
     * Whether the class is a model of the engine.
     */
    public static function isModel(Class_ $class): bool
    {
        $parent = $class->extends === null ? '' : CodebaseTree::resolvedNameOf($class->extends);

        return $parent !== '' && ParsedFile::isLoadable($parent) && ParsedFile::matchesType($parent, DomainModel::class);
    }
}
