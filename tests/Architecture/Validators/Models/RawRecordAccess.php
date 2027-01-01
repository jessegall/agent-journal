<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Rows read or written past their model: a DB facade query or statement, or a connection's table().
 * Schema DDL through DB::statement('ALTER TABLE ...') and transaction control stay allowed.
 *
 * @extends CodeValidator<Violation>
 */
final readonly class RawRecordAccess extends CodeValidator
{
    private const string DB = 'Illuminate\\Support\\Facades\\DB';

    /**
     * The query builder calls that read a table named as text, past the model that owns it.
     */
    /**
     * A table's name, with an alias or not, as a builder call gives it; a collection's join() glues text instead.
     */
    private const string TABLE_NAME = '/^[a-z_]+( as [a-z_]+)?$/';

    private const array TABLE_NAMING_CALLS = ['from', 'join', 'leftjoin', 'rightjoin', 'crossjoin'];

    /**
     * The DB facade methods that read or write rows.
     */
    private const array RECORD_METHODS = [
        'table',
        'select',
        'selectone',
        'scalar',
        'cursor',
        'insert',
        'update',
        'delete',
        'statement',
        'unprepared',
        'affectingstatement',
        'query',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'raw-row-access-5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $hasFacade = stripos($file->code, 'db') !== false;

        $hasTableCall = array_any(
            ['table', ...self::TABLE_NAMING_CALLS],
            fn (string $method) => stripos($file->code, $method) !== false,
        );

        if (! $hasFacade && ! $hasTableCall) {
            return [];
        }

        $violations = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            if ($call->name instanceof Identifier && $this->isRecordQuery($call, $call->name)) {
                $violations[] = $this->violation($file, $call, 'DB::'.$call->name->toString().'()');
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $isCallOnSelf = $call->var instanceof Variable && $call->var->name === 'this';

            if ($call->name instanceof Identifier && $call->name->toLowerString() === 'table' && ! $isCallOnSelf) {
                $violations[] = $this->violation($file, $call, '->table()');
            }

            $isFromOrJoin = $call->name instanceof Identifier && in_array($call->name->toLowerString(), self::TABLE_NAMING_CALLS, true);

            if ($isFromOrJoin && $this->namesTable($call)) {
                $violations[] = $this->violation($file, $call, '->'.$call->name->toString().'()');
            }
        }

        return $violations;
    }

    /**
     * @param  StaticCall  $call
     * @param  Identifier  $name
     * @return bool
     */
    private function isRecordQuery(StaticCall $call, Identifier $name): bool
    {
        if (! $call->class instanceof Name || $call->class->toString() !== self::DB) {
            return false;
        }

        $method = $name->toLowerString();

        return in_array($method, self::RECORD_METHODS, true) && ($method !== 'statement' || ! $this->changesSchema($call));
    }

    /**
     * Whether a from() call names a table as text, as a query builder reading another table does.
     */
    private function namesTable(MethodCall $call): bool
    {
        if ($call->isPartialFunctionApplication()) {
            return false;
        }

        $arguments = $call->getArgs();

        $table = $arguments === [] ? null : $arguments[0]->value;

        return $table instanceof String_ && self::regexMatch(self::TABLE_NAME, $table->value) === 1;
    }

    /**
     * A statement whose SQL text alters or creates a schema object, such as a check constraint.
     */
    private function changesSchema(StaticCall $call): bool
    {
        if ($call->isPartialFunctionApplication()) {
            return false;
        }

        $sql = $call->getArgs()[0]->value ?? null;

        while ($sql instanceof Concat) {
            $sql = $sql->left;
        }

        return $sql instanceof String_ && self::regexMatch('/^\\s*(ALTER|CREATE|DROP) /i', $sql->value) === 1;
    }

    /**
     * @param  ParsedFile  $file
     * @param  MethodCall|StaticCall  $call
     * @param  string  $recordAccessExpression
     * @return Violation
     */
    private function violation(ParsedFile $file, MethodCall|StaticCall $call, string $recordAccessExpression): Violation
    {
        return new Violation(
            $file->path,
            $call->getStartLine(),
            $recordAccessExpression,
            'none',
            'none',
            ViolationType::RawRecordAccess,
        );
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
