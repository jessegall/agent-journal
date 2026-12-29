<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Foreach_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A column that names a record of the journal and has another type than its id, judged by what the migrations leave
 * behind. Each fault is "table.column".
 *
 * A column ending in _id names a record when its name ends with that of a table, when a column of its type stands beside
 * it, or when its name ends with that of a column that has the type of an id.
 *
 * @extends CodeValidator<array{file: string, action: string, table: string, column: string, type: string}>
 */
final readonly class IdColumnValidator extends CodeValidator
{
    private const string MIGRATION_PATH = '#/migrations/[^/]+\.php$#';

    /**
     * The length of an id of the journal.
     */
    private const int ID_LENGTH = 26;

    private const array ID_METHODS = ['ulid', 'foreignUlid'];

    private const array TEXT_METHODS = ['string', 'char', 'text', 'uuid'];

    private const array MORPH_METHODS = ['ulidMorphs', 'nullableUlidMorphs'];

    /**
     * A statement that changes columns of a table, with the table and its changes.
     */
    private const string ALTER_TABLE = '/alter table ([a-z_]+)((?:\s*alter column [a-z_]+ type [a-z]+(?:\(\d+\))?,?)+)/i';

    private const string ALTERED_ID = '/alter column ([a-z_]+) type char\(26\)/i';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'id-columns:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('database/migrations'),
            base_path('app/Engine'),
            ...self::domainFolders('database/migrations'),
        ];
    }

    /**
     * What a migration does to its tables going up, in the order it does it.
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::MIGRATION_PATH, $file->path) !== 1) {
            return [];
        }

        $name = basename($file->path);
        $steps = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if ($method->name->toString() === 'up') {
                $steps = [
                    ...$steps,
                    ...self::schemaStepsOf($method, $file, $name),
                    ...self::alteredStepsOf($method, $name),
                ];
            }
        }

        return [...$steps, ...self::typedStepsOf($file, $name)];
    }

    /**
     * The columns that are left with another type than the id they name, once every migration ran in order.
     *
     * @param  array<string, list<array{file: string, action: string, table: string, column: string, type: string}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $tables = self::tablesAfter(array_merge([], ...array_values($facts)));
        $records = array_map(static fn (string $table): string => Str::singular($table), array_keys($tables));
        $idNames = [];

        foreach ($tables as $columns) {
            $idNames = [...$idNames, ...array_keys(array_filter($columns, static fn (string $type) => $type === 'id'))];
        }

        $idNames = array_values(array_unique(array_filter($idNames, static fn (string $name) => $name !== 'id')));
        $faults = [];

        foreach ($tables as $table => $columns) {
            foreach ($columns as $column => $type) {
                $isWrong = $type === 'text' && str_ends_with($column, '_id');

                if ($isWrong && self::namesRecord($column, $columns, $records, $idNames)) {
                    $faults[] = "{$table}.{$column}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give a column that holds an id the type of that id, or its index is not used: foreignUlid or ulid in a new '
            .'table, and an IdColumnMigration for one that was shipped.';
    }

    /**
     * Whether the column names a record of the journal.
     *
     * @param  string  $column
     * @param  array<string, string>  $columns
     * @param  list<string>  $records
     * @param  list<string>  $idNames
     * @return bool
     */
    private static function namesRecord(string $column, array $columns, array $records, array $idNames): bool
    {
        $subject = substr($column, 0, -3);

        if (array_key_exists("{$subject}_type", $columns)) {
            return true;
        }

        $isNamedAfter = static fn (string $name, string $end): bool => $name === $end || str_ends_with($name, "_{$end}");

        return array_any($records, static fn (string $record) => $isNamedAfter($subject, $record))
            || array_any($idNames, static fn (string $name) => $isNamedAfter($column, $name));
    }

    /**
     * The columns of each table with their type, after every step in the order of the migrations.
     *
     * @param  list<array{file: string, action: string, table: string, column: string, type: string}>  $steps
     * @return array<string, array<string, string>>
     */
    private static function tablesAfter(array $steps): array
    {
        usort($steps, static fn (array $first, array $second): int => $first['file'] <=> $second['file']);

        $tables = [];

        foreach ($steps as ['action' => $action, 'table' => $table, 'column' => $column, 'type' => $type]) {
            if ($action === 'declare') {
                $tables[$table][$column] = $type;
            } elseif ($action === 'create') {
                $tables[$table] = [];
            } elseif ($action === 'drop') {
                unset($tables[$table]);
            } elseif ($action === 'drop-column') {
                unset($tables[$table][$column]);
            } elseif ($action === 'rename') {
                $tables[$type] = $tables[$table] ?? [];

                unset($tables[$table]);
            } elseif (isset($tables[$table][$column])) {
                $tables[$table][$type] = $tables[$table][$column];

                unset($tables[$table][$column]);
            }
        }

        return $tables;
    }

    /**
     * The steps of the Schema calls in the method.
     *
     * @param  ClassMethod  $method
     * @param  ParsedFile  $source
     * @param  string  $file
     * @return list<array{file: string, action: string, table: string, column: string, type: string}>
     */
    private static function schemaStepsOf(ClassMethod $method, ParsedFile $source, string $file): array
    {
        $steps = [];
        $looped = self::loopedNames($method, $source);

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], StaticCall::class) as $call) {
            $isSchema = $call->class instanceof Name && $call->class->getLast() === 'Schema';

            if (! $isSchema || ! $call->name instanceof Identifier) {
                continue;
            }

            $action = $call->name->toString();

            foreach (self::tablesNamedBy($call, $looped) as $table) {
                if ($action === 'drop' || $action === 'dropIfExists') {
                    $steps[] = self::step($file, 'drop', $table);
                } elseif ($action === 'rename') {
                    $steps[] = self::step($file, 'rename', $table, type: self::textAt($call->args, 1));
                } elseif ($action === 'create' || $action === 'table') {
                    $steps = [...$steps, ...self::blueprintStepsOf($call, $file, $table)];
                }
            }
        }

        return $steps;
    }

    /**
     * The tables the call names: one written out, or each one of the loop around it.
     *
     * @param  StaticCall  $call
     * @param  array<string, list<string>>  $looped
     * @return list<string>
     */
    private static function tablesNamedBy(StaticCall $call, array $looped): array
    {
        $argument = $call->args[0] ?? null;

        if (! $argument instanceof Arg) {
            return [];
        }

        if ($argument->value instanceof String_) {
            return [$argument->value->value];
        }

        $variable = $argument->value instanceof Variable ? $argument->value->name : '';

        if (is_string($variable)) {
            return $looped[$variable] ?? [];
        }

        return [];
    }

    /**
     * The texts each variable of a loop in the method stands for, by its name.
     *
     * @param  ClassMethod  $method
     * @param  ParsedFile  $source
     * @return array<string, list<string>>
     */
    private static function loopedNames(ClassMethod $method, ParsedFile $source): array
    {
        $constants = [];

        foreach (NodeIndex::findInstanceOf($source->statements, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $constant) {
                $constants[$constant->name->toString()] = self::textsOf($constant->value);
            }
        }

        $looped = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Foreach_::class) as $loop) {
            if (! $loop->valueVar instanceof Variable || ! is_string($loop->valueVar->name)) {
                continue;
            }

            $isConstant = $loop->expr instanceof ClassConstFetch && $loop->expr->name instanceof Identifier;

            $looped[$loop->valueVar->name] = $isConstant
                ? $constants[$loop->expr->name->toString()] ?? []
                : self::textsOf($loop->expr);
        }

        return $looped;
    }

    /**
     * The columns a statement written out in the method gives the type of an id.
     *
     * @param  ClassMethod  $method
     * @param  string  $file
     * @return list<array{file: string, action: string, table: string, column: string, type: string}>
     */
    private static function alteredStepsOf(ClassMethod $method, string $file): array
    {
        $steps = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], String_::class) as $text) {
            self::regexMatchAll(self::ALTER_TABLE, $text->value, $statements, PREG_SET_ORDER);

            foreach ($statements as [, $table, $changes]) {
                self::regexMatchAll(self::ALTERED_ID, $changes, $altered);

                foreach ($altered[1] as $column) {
                    $steps[] = self::step($file, 'declare', $table, $column, 'id');
                }
            }
        }

        return $steps;
    }

    /**
     * The steps of the closure that creates or changes a table.
     *
     * @param  StaticCall  $call
     * @param  string  $file
     * @param  string  $table
     * @return list<array{file: string, action: string, table: string, column: string, type: string}>
     */
    private static function blueprintStepsOf(StaticCall $call, string $file, string $table): array
    {
        $change = $call->args[1] ?? null;

        if (! $change instanceof Arg || ! $change->value instanceof Closure) {
            return [];
        }

        $blueprint = $change->value->params[0]->var ?? null;
        $isCreated = $call->name instanceof Identifier && $call->name->toString() === 'create';
        $steps = $isCreated ? [self::step($file, 'create', $table)] : [];

        foreach (NodeIndex::findInstanceOf($change->value->stmts, MethodCall::class) as $column) {
            $isOnTable = $column->var instanceof Variable
                && $blueprint instanceof Variable
                && $column->var->name === $blueprint->name;

            if ($isOnTable && $column->name instanceof Identifier) {
                $steps = [...$steps, ...self::columnStepsOf($column, $column->name->toString(), $file, $table)];
            }
        }

        return $steps;
    }

    /**
     * The steps of one call on the table.
     *
     * @param  MethodCall  $call
     * @param  string  $method
     * @param  string  $file
     * @param  string  $table
     * @return list<array{file: string, action: string, table: string, column: string, type: string}>
     */
    private static function columnStepsOf(MethodCall $call, string $method, string $file, string $table): array
    {
        $column = self::textAt($call->args, 0);

        if ($method === 'dropColumn' || $method === 'dropConstrainedForeignId') {
            $dropped = [$column, ...self::textsOf($call->args[0] ?? null)];

            return array_map(static fn (string $name) => self::step($file, 'drop-column', $table, $name), $dropped);
        }

        if ($column === '') {
            return [];
        }

        if ($method === 'renameColumn') {
            return [self::step($file, 'rename-column', $table, $column, self::textAt($call->args, 1))];
        }

        if (in_array($method, self::MORPH_METHODS, true)) {
            return [
                self::step($file, 'declare', $table, "{$column}_id", 'id'),
                self::step($file, 'declare', $table, "{$column}_type", 'text'),
            ];
        }

        if (in_array($method, self::ID_METHODS, true) || ($method === 'char' && self::isIdLength($call))) {
            return [self::step($file, 'declare', $table, $column, 'id')];
        }

        if (in_array($method, self::TEXT_METHODS, true)) {
            return [self::step($file, 'declare', $table, $column, 'text')];
        }

        return [];
    }

    /**
     * The columns an IdColumnMigration gives the type of an id.
     *
     * @param  ParsedFile  $file
     * @param  string  $name
     * @return list<array{file: string, action: string, table: string, column: string, type: string}>
     */
    private static function typedStepsOf(ParsedFile $file, string $name): array
    {
        $steps = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->extends?->getLast() !== 'IdColumnMigration') {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, ArrayItem::class) as $item) {
                if (! $item->key instanceof String_) {
                    continue;
                }

                foreach (self::textsOf($item->value) as $column) {
                    $steps[] = self::step($name, 'declare', $item->key->value, $column, 'id');
                }
            }
        }

        return $steps;
    }

    /**
     * One step of a migration.
     *
     * @param  string  $file
     * @param  string  $action
     * @param  string  $table
     * @param  string  $column
     * @param  string  $type
     * @return array{file: string, action: string, table: string, column: string, type: string}
     */
    private static function step(
        string $file,
        string $action,
        string $table,
        string $column = '',
        string $type = '',
    ): array {
        return [
            'file' => $file,
            'action' => $action,
            'table' => $table,
            'column' => $column,
            'type' => $type,
        ];
    }

    /**
     * Whether the call makes a column as long as an id.
     */
    private static function isIdLength(MethodCall $call): bool
    {
        $length = $call->args[1] ?? null;

        return $length instanceof Arg && $length->value instanceof Int_ && $length->value->value === self::ID_LENGTH;
    }

    /**
     * The text of the argument at that place; blank when it is no text.
     *
     * @param  array<array-key, mixed>  $arguments
     * @param  int  $place
     * @return string
     */
    private static function textAt(array $arguments, int $place): string
    {
        $argument = $arguments[$place] ?? null;

        if ($argument instanceof Arg && $argument->value instanceof String_) {
            return $argument->value->value;
        }

        return '';
    }

    /**
     * The texts of an array, given as it is or as an argument.
     *
     * @param  mixed  $value
     * @return list<string>
     */
    private static function textsOf(mixed $value): array
    {
        $array = $value instanceof Arg ? $value->value : $value;

        if (! $array instanceof Array_) {
            return [];
        }

        $texts = array_filter($array->items, static fn (ArrayItem $item) => $item->value instanceof String_);

        return array_values(array_map(static fn (ArrayItem $item): string => $item->value->value, $texts));
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                    new FixtureCase('a text column that names a record is found', ['tests/Fixtures/IdColumns'], [
                        'planted_notes.holder_actor_id',
                        'planted_notes.planted_thing_id',
                        'planted_notes.record_id',
                        'planted_notes.reply_run_id',
                    ]),
                ];
            }
        };
    }
}
