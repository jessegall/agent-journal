<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use PhpParser\Error;
use PhpParser\Node\Arg;
use PhpParser\Node\ArgPlaceholder;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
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
        'uuid',
    ];

    private const array NEW_TABLE_OPERATIONS = [
        'bigIncrements',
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

        $return = array_pop($statements);

        if (! $return instanceof Return_ || ! array_all($statements, $this->isDeclaration(...))) {
            return false;
        }

        $new = $return->expr;

        if (! $new instanceof New_ || $new->args !== [] || ! $new->class instanceof Class_) {
            return false;
        }

        return $this->isMarked($new->class) || $this->allowsMigration($new->class);
    }

    /**
     * Whether the migration says itself that the installed version can go on beside it.
     */
    private function isMarked(Class_ $class): bool
    {
        $attributes = array_merge(...array_column($class->attrGroups, 'attrs'));

        return array_any(
            $attributes,
            static fn (Attribute $attribute): bool => $attribute->name->toString() === RunsBesideOldVersion::class,
        );
    }

    /**
     * Whether this top-level statement only declares names or PHP settings.
     */
    private function isDeclaration(Stmt $statement): bool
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

        return array_all($up->stmts, fn (Stmt $step): bool => $this->allowsSchemaStep($step, $allowsOnlineIndex));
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
     */
    private function allowsSchemaStep(Stmt $step, bool $onlineIndex): bool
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

        return array_all(
            $body->stmts,
            fn (Stmt $change): bool => $this->allowsTableStep($change, $variable, $createsTable, $onlineIndex),
        );
    }

    /**
     * Whether a blueprint statement adds only columns or indexes that the installed code can use.
     */
    private function allowsTableStep(Stmt $step, string $table, bool $createsTable, bool $onlineIndex): bool
    {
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

        if ($operation === 'index') {
            return $onlineIndex
                && array_keys($modifiers) === ['online']
                && $this->isEnabled($modifiers['online']);
        }

        return in_array($operation, self::COLUMNS, true) && $this->allowsNewColumn($modifiers);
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
        ];

        if (array_diff_key($modifiers, $leftOut) !== []) {
            return false;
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
        return $argument instanceof Arg && $argument->name === null && ! $argument->unpack
            && $this->isLiteral($argument->value);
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
