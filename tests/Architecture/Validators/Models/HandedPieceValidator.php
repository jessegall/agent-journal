<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\IdParameterReader;
use Tests\Architecture\Validators\Domains\HandlerAssertValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command handler that takes a record or the command's Data apart before it calls a model: the model gets both whole,
 * and reads what it needs itself. Each fault is "line<TAB>Handler hands $data->mode to prepareCheckout".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandedPieceValidator extends CodeValidator
{
    /**
     * What a handler is bound that is no model: the command, its Data, an Option of a record and a list.
     */
    private const string NO_MODEL = '/(?:Command|Data|Dto|Option|array|Collection)$/';

    /**
     * A call that finds a record by its id, which the command gives.
     */
    private const string FINDING_CALL = '/^(?:get|find|has|count|all|first)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'handed-piece:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! HandlerAssertValidator::isHandler($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                array_push($faults, ...self::faultsOf($method, (string) $class->name));
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Hand the model the whole record and the whole Data, and let it read what it needs.';
    }

    /**
     * The pieces one method of the handler hands to models.
     *
     * @param  ClassMethod  $method
     * @param  string  $handler
     * @return list<string>
     */
    private static function faultsOf(ClassMethod $method, string $handler): array
    {
        $types = self::typesOf($method);
        $faults = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            $called = $call->name instanceof Identifier ? $call->name->toString() : '';

            foreach (self::piecesIn($call, $called, $types) as $piece) {
                $faults[] = "{$call->getStartLine()}\t{$handler} hands {$piece} to {$called}";
            }
        }

        return $faults;
    }

    /**
     * The short type of each parameter of the method, by its name.
     *
     * @param  ClassMethod  $method
     * @return array<string, string>
     */
    private static function typesOf(ClassMethod $method): array
    {
        $types = [];

        foreach ($method->params as $parameter) {
            if (
                $parameter->type instanceof Name
                && $parameter->var instanceof Variable
                && is_string($parameter->var->name)
            ) {
                $types[$parameter->var->name] = $parameter->type->getLast();
            }
        }

        return $types;
    }

    /**
     * The pieces of records, Data and the command in the arguments of a call on a model, as they are written.
     *
     * @param  MethodCall  $call
     * @param  string  $called
     * @param  array<string, string>  $types
     * @return list<string>
     */
    private static function piecesIn(MethodCall $call, string $called, array $types): array
    {
        $receiver = $call->var instanceof Variable && is_string($call->var->name) ? ($types[$call->var->name] ?? '') : '';

        if ($receiver === '' || $called === '' || self::regexMatch(self::NO_MODEL, $receiver) === 1) {
            return [];
        }

        $pieces = [];

        foreach ($call->getRawArgs() as $argument) {
            $piece = $argument instanceof Arg ? self::pieceOf($argument, $called, $types) : '';

            if ($piece !== '') {
                $pieces[] = $piece;
            }
        }

        return $pieces;
    }

    /**
     * The argument as it is written when it is one value of a Data, the id of a record, or an id of the command that the
     * call does not look up; empty for another.
     *
     * @param  Arg  $argument
     * @param  string  $called
     * @param  array<string, string>  $types
     * @return string
     */
    private static function pieceOf(Arg $argument, string $called, array $types): string
    {
        $value = $argument->value;

        if (! $value instanceof PropertyFetch && ! $value instanceof MethodCall) {
            return '';
        }

        $holder = $value->var instanceof Variable && is_string($value->var->name) ? $value->var->name : '';
        $read = $value->name instanceof Identifier ? $value->name->toString() : '';
        $type = $types[$holder] ?? '';

        if ($type === '' || $read === '') {
            return '';
        }

        $isPiece = match (true) {
            str_ends_with($type, 'Command') => str_ends_with($read, 'Id') && self::regexMatch(self::FINDING_CALL, $called) !== 1,
            str_ends_with($type, 'Data') => $value instanceof PropertyFetch,
            default => in_array($read, ['id', ...IdParameterReader::ID_METHODS], true),
        };

        if ($isPiece) {
            return "\${$holder}->{$read}";
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A value of the Data and the id of a record handed to a model are found; whole ones and values of the command are not.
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
                        'a value of the Data, the id of a record and an id of the command are found; whole ones, an id that is looked up and a call on a reader are not',
                        ['tests/Fixtures/HandedPieces'],
                        [
                            "19\tMoveBookHandler hands \$data->row to moveBook",
                            "19\tMoveBookHandler hands \$actor->actorId to moveBook",
                            "19\tMoveBookHandler hands \$command->bookId to moveBook",
                        ],
                    ),
                ];
            }
        };
    }
}
