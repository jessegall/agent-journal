<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Attributes\HoldsRequests;
use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use App\Engine\Updates\Enums\MigrationVerdict;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArgPlaceholder;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\VariadicPlaceholder;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * Identifies migrations whose schema changes let the installed server continue serving.
 */
final class MigrationCompatibility
{
    private const array COLUMNS = [
        'bigInteger',
        'boolean',
        'char',
        'date',
        'dateTime',
        'dateTimeTz',
        'decimal',
        'double',
        'float',
        'foreignId',
        'foreignUlid',
        'foreignUuid',
        'integer',
        'json',
        'jsonb',
        'longText',
        'mediumText',
        'smallInteger',
        'string',
        'text',
        'time',
        'timestamp',
        'timestampTz',
        'ulid',
        'unsignedBigInteger',
        'unsignedInteger',
        'unsignedSmallInteger',
        'uuid',
    ];

    private const array NEW_TABLE_OPERATIONS = [
        'bigIncrements',
        'comment',
        'id',
        'index',
        'primary',
        'timestamps',
        'timestampsTz',
        'unique',
    ];

    private const array NEW_TABLE_MODIFIERS = [
        'cascadeOnDelete',
        'constrained',
        'default',
        'index',
        'nullable',
        'on',
        'onDelete',
        'primary',
        'references',
        'unique',
        'useCurrent',
    ];

    /**
     * The query calls that write values into rows.
     */
    private const array WRITES = [
        'insert',
        'insertGetId',
        'insertOrIgnore',
        'update',
        'updateOrCreate',
        'updateOrInsert',
        'upsert',
    ];

    /**
     * Whether the migration consists entirely of schema changes allowed alongside the installed code.
     */
    public function allowsOldVersion(string $source): bool
    {
        try {
            $parser = new ParserFactory()->createForNewestSupportedVersion();
            $statements = $parser->parse($source) ?? [];
            $traverser = new NodeTraverser(new NameResolver());

            $traverser->traverse($statements);
        } catch (Error) {
            return false;
        }

        return $this->verdictOf($statements) === MigrationVerdict::RunsBeside;
    }

    /**
     * What a migration means for the installed version.
     *
     * @param  array<Node>  $statements  the tree of its file, every name resolved
     * @return MigrationVerdict
     */
    public function verdictOf(array $statements): MigrationVerdict
    {
        $return = array_pop($statements);

        if (! $return instanceof Return_ || ! array_all($statements, $this->isDeclaration(...))) {
            return MigrationVerdict::NotShown;
        }

        $new = $return->expr;

        if (! $new instanceof New_ || $new->args !== [] || ! $new->class instanceof Class_) {
            return MigrationVerdict::NotShown;
        }

        $class = $new->class;

        if ($this->isMarked($class, HoldsRequests::class)) {
            return MigrationVerdict::HoldsByChoice;
        }

        if ($this->writesAValue($class)) {
            return MigrationVerdict::WritesAValue;
        }

        if ($this->isMarked($class, RunsBesideOldVersion::class) || $this->allowsMigration($class)) {
            return MigrationVerdict::RunsBeside;
        }

        return MigrationVerdict::NotShown;
    }

    /**
     * Whether up writes a fixed word, such as the value of an enum, into a column the installed version already reads.
     */
    private function writesAValue(Class_ $class): bool
    {
        $up = $class->getMethod('up');

        if ($up === null) {
            return false;
        }

        $steps = (array) $up->stmts;
        $calls = new NodeFinder()->findInstanceOf($steps, MethodCall::class);
        $added = $this->addedColumns($steps);

        return array_any($calls, $this->writesAValueBy(?, $added));
    }

    /**
     * Whether the call writes a fixed word into a column that is not new in this migration.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $added  each new column as "table.column", and "table.*" for a new table
     * @return bool
     */
    private function writesAValueBy(MethodCall $call, array $added): bool
    {
        if (! $call->name instanceof Identifier || ! in_array($call->name->toString(), self::WRITES, true)) {
            return false;
        }

        $new = [];

        foreach ($this->tableOf($call) as $table) {
            if (in_array("{$table}.*", $added, true)) {
                return false;
            }

            foreach ($added as $column) {
                if (str_starts_with($column, "{$table}.")) {
                    $new[] = substr($column, strlen($table) + 1);
                }
            }
        }

        $items = new NodeFinder()->findInstanceOf($call->args, ArrayItem::class);

        return array_any(
            $items,
            fn (ArrayItem $item): bool => $item->key instanceof String_ && ! in_array($item->key->value, $new, true)
                && $this->isFixedWord($item->value),
        );
    }

    /**
     * The table a query writes into, none when the query does not name it.
     *
     * @param  MethodCall  $call
     * @return Option<string>
     */
    private function tableOf(MethodCall $call): Option
    {
        $root = $call->var;

        while ($root instanceof MethodCall) {
            $root = $root->var;
        }

        if (! $root instanceof StaticCall || ! $root->class instanceof Name || $root->class->toString() !== DB::class) {
            return new None();
        }

        $argument = $root->args[0] ?? null;

        if (! $argument instanceof Arg || ! $argument->value instanceof String_) {
            return new None();
        }

        [$table] = explode(' ', $argument->value->value);

        return new Some($table);
    }

    /**
     * Whether the value is a word the source spells out: a text or a case of an enum.
     */
    private function isFixedWord(Expr $value): bool
    {
        if ($value instanceof Ternary) {
            return ($value->if !== null && $this->isFixedWord($value->if)) || $this->isFixedWord($value->else);
        }

        if ($value instanceof Match_) {
            return array_any($value->arms, fn (Node\MatchArm $arm): bool => $this->isFixedWord($arm->body));
        }

        if ($value instanceof PropertyFetch) {
            return $value->var instanceof ClassConstFetch;
        }

        if ($value instanceof ClassConstFetch) {
            return $value->class instanceof Name && ! $value->class->isSpecialClassName();
        }

        return $value instanceof String_;
    }

    /**
     * The columns the steps add, each as "table.column", and "table.*" for a table they create.
     *
     * @param  array<Stmt>  $steps
     * @return list<string>
     */
    private function addedColumns(array $steps): array
    {
        $added = [];

        foreach (new NodeFinder()->findInstanceOf($steps, StaticCall::class) as $schema) {
            $table = $schema->args[0] ?? null;
            $definition = $schema->args[1] ?? null;

            if (! $this->isSchemaCall($schema) || ! $table instanceof Arg || ! $table->value instanceof String_
                || ! $definition instanceof Arg || ! $definition->value instanceof Closure) {
                continue;
            }

            if ($schema->name instanceof Identifier && $schema->name->toString() === 'create') {
                $added[] = "{$table->value->value}.*";
            }

            foreach (new NodeFinder()->findInstanceOf($definition->value->stmts, MethodCall::class) as $column) {
                $name = $column->args[0] ?? null;

                if ($column->name instanceof Identifier && in_array($column->name->toString(), self::COLUMNS, true)
                    && $name instanceof Arg && $name->value instanceof String_) {
                    $added[] = "{$table->value->value}.{$name->value->value}";
                }
            }
        }

        return $added;
    }

    /**
     * Whether the call is one on the Schema facade.
     */
    private function isSchemaCall(StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->class->toString() === Schema::class;
    }

    /**
     * Whether the migration carries the mark.
     *
     * @param  Class_  $class
     * @param  class-string  $mark
     * @return bool
     */
    private function isMarked(Class_ $class, string $mark): bool
    {
        $attributes = array_merge(...array_column($class->attrGroups, 'attrs'));

        return array_any(
            $attributes,
            static fn (Attribute $attribute): bool => $attribute->name->toString() === $mark,
        );
    }

    /**
     * Whether this top-level statement only declares names or PHP settings.
     */
    private function isDeclaration(Node $statement): bool
    {
        return $statement instanceof Stmt\Declare_
            || $statement instanceof Stmt\Use_
            || $statement instanceof Stmt\GroupUse;
    }

    /**
     * Whether this migration uses the standard Laravel constructor and only recognized schema calls in up.
     */
    private function allowsMigration(Class_ $class): bool
    {
        if ($class->extends?->toString() !== Migration::class
            || ! array_all($class->stmts, $this->isMigrationMember(...))) {
            return false;
        }

        $up = $class->getMethod('up');

        if ($up === null || $up->stmts === null) {
            return false;
        }

        $property = $class->getProperty('withinTransaction');
        $value = $property?->props[0]->default;
        $allowsOnlineIndex = $value instanceof ConstFetch && $value->name->toLowerString() === 'false';

        $empty = [];

        foreach ($up->stmts as $step) {
            if (! $this->allowsSchemaStep($step, $allowsOnlineIndex, $empty)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the declaration leaves Laravel's migration lifecycle in place.
     */
    private function isMigrationMember(Stmt $member): bool
    {
        if ($member instanceof ClassMethod) {
            return in_array($member->name->toLowerString(), ['up', 'down'], true);
        }

        return $member instanceof Property && count($member->props) === 1
            && $member->props[0]->name->toString() === 'withinTransaction'
            && $member->props[0]->default instanceof ConstFetch
            && $this->isScalarValue($member->props[0]->default);
    }

    /**
     * Whether the statement creates a table or makes a compatible addition to an existing one.
     *
     * @param  Stmt  $step
     * @param  bool  $onlineIndex
     * @param  list<string>  $empty  the columns added without a value so far, each as "table.column"
     * @return bool
     */
    private function allowsSchemaStep(Stmt $step, bool $onlineIndex, array &$empty): bool
    {
        if (! $step instanceof Expression || ! $step->expr instanceof StaticCall) {
            return false;
        }

        $call = $step->expr;

        if (! $call->class instanceof Name
            || $call->class->toString() !== Schema::class
            || ! $call->name instanceof Identifier) {
            return false;
        }

        $operation = $call->name->toString();

        if (! in_array($operation, ['create', 'table'], true) || count($call->args) !== 2) {
            return false;
        }

        [$table, $definition] = $call->args;

        if (! $table instanceof Arg || ! $table->value instanceof String_ || ! $definition instanceof Arg) {
            return false;
        }

        $body = $definition->value;

        if (! $body instanceof Closure || $body->uses !== [] || count($body->params) !== 1) {
            return false;
        }

        $blueprint = $body->params[0]->var;

        if (! $blueprint instanceof Variable || ! is_string($blueprint->name)) {
            return false;
        }

        $variable = $blueprint->name;
        $createsTable = $operation === 'create';

        $name = $table->value->value;

        foreach ($body->stmts as $change) {
            if (! $this->allowsTableStep($change, $variable, $name, $createsTable, $onlineIndex, $empty)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether a blueprint statement adds only columns or indexes that the installed code can use.
     *
     * @param  Stmt  $step
     * @param  string  $table  the variable of the blueprint
     * @param  string  $tableName
     * @param  bool  $createsTable
     * @param  bool  $onlineIndex
     * @param  list<string>  $empty  the columns added without a value so far, which this step may add to
     * @return bool
     */
    private function allowsTableStep(
        Stmt $step,
        string $table,
        string $tableName,
        bool $createsTable,
        bool $onlineIndex,
        array &$empty,
    ): bool {
        if (! $step instanceof Expression) {
            return false;
        }

        $call = $step->expr;
        $modifiers = [];

        while ($call instanceof MethodCall && $call->var instanceof MethodCall) {
            if (! $call->name instanceof Identifier || ! array_all($call->args, $this->isLiteralArgument(...))) {
                return false;
            }

            $name = $call->name->toString();

            if (isset($modifiers[$name])) {
                return false;
            }

            $modifiers[$name] = $call;

            $call = $call->var;
        }

        if (! $call instanceof MethodCall || ! $call->var instanceof Variable || $call->var->name !== $table
            || ! $call->name instanceof Identifier || ! array_all($call->args, $this->isLiteralArgument(...))) {
            return false;
        }

        $operation = $call->name->toString();

        if ($createsTable) {
            $isColumn = in_array($operation, self::COLUMNS, true);
            $isTableOperation = in_array($operation, self::NEW_TABLE_OPERATIONS, true);

            return ($isColumn || $isTableOperation)
                && array_diff_key($modifiers, array_flip(self::NEW_TABLE_MODIFIERS)) === [];
        }

        if ($operation === 'comment') {
            return $modifiers === [];
        }

        if (in_array($operation, ['index', 'unique'], true)) {
            return $onlineIndex
                && array_keys($modifiers) === ['online']
                && $this->isEnabled($modifiers['online'])
                && ($operation === 'index' || $this->coversOnly($call, $tableName, $empty));
        }

        if (! in_array($operation, self::COLUMNS, true) || ! $this->allowsNewColumn($modifiers)) {
            return false;
        }

        $column = $call->args[0] ?? null;

        if (! isset($modifiers['default']) && ! isset($modifiers['useCurrent'])
            && $column instanceof Arg && $column->value instanceof String_) {
            $empty[] = "{$tableName}.{$column->value->value}";
        }

        return true;
    }

    /**
     * Whether every column of the index on the table is one of these.
     *
     * @param  MethodCall  $index
     * @param  string  $table
     * @param  list<string>  $columns  each as "table.column"
     * @return bool
     */
    private function coversOnly(MethodCall $index, string $table, array $columns): bool
    {
        $argument = $index->args[0] ?? null;

        if (! $argument instanceof Arg) {
            return false;
        }

        $value = $argument->value;
        $values = $value instanceof Array_ ? array_column($value->items, 'value') : [$value];

        return $values !== [] && array_all(
            $values,
            static fn (Expr $column): bool => $column instanceof String_
                && in_array("{$table}.{$column->value}", $columns, true),
        );
    }

    /**
     * Whether the new column can be left out of inserts by the installed version.
     *
     * @param  array<string, MethodCall>  $modifiers
     * @return bool
     */
    private function allowsNewColumn(array $modifiers): bool
    {
        $leftOut = [
            'default' => true,
            'nullable' => true,
            'useCurrent' => true,
        ];

        if (array_diff_key($modifiers, $leftOut) !== []) {
            return false;
        }

        if (isset($modifiers['useCurrent']) && $this->isEnabled($modifiers['useCurrent'])) {
            return true;
        }

        if (isset($modifiers['nullable']) && $this->isEnabled($modifiers['nullable'])) {
            return true;
        }

        if (! isset($modifiers['default']->args[0])) {
            return false;
        }

        $default = $modifiers['default']->args[0];

        return $default instanceof Arg && $this->isScalarValue($default->value);
    }

    /**
     * Whether a boolean modifier is enabled, including by its default.
     */
    private function isEnabled(MethodCall $call): bool
    {
        if ($call->args === []) {
            return true;
        }

        $argument = $call->args[0];

        return count($call->args) === 1 && $argument instanceof Arg && $argument->value instanceof ConstFetch
            && $argument->value->name->toLowerString() === 'true';
    }

    /**
     * Whether the argument supplies data without running unrelated code.
     */
    private function isLiteralArgument(Arg|ArgPlaceholder|VariadicPlaceholder $argument): bool
    {
        return $argument instanceof Arg && ! $argument->unpack && $this->isLiteral($argument->value);
    }

    /**
     * Whether a value stands in the source without another expression to evaluate.
     */
    private function isLiteral(Expr $value): bool
    {
        if ($value instanceof Array_) {
            return array_all(
                $value->items,
                fn (ArrayItem $item): bool => ! $item->unpack && ! $item->byRef
                    && ($item->key === null || $this->isScalarValue($item->key)) && $this->isScalarValue($item->value),
            );
        }

        return $this->isScalarValue($value)
            || ($value instanceof ConstFetch && $value->name->toLowerString() === 'null');
    }

    /**
     * Whether the value is a literal string, number or boolean.
     */
    private function isScalarValue(Expr $value): bool
    {
        return $value instanceof String_ || $value instanceof Scalar\Int_ || $value instanceof Scalar\Float_
            || ($value instanceof ConstFetch && in_array($value->name->toLowerString(), ['true', 'false'], true));
    }
}
