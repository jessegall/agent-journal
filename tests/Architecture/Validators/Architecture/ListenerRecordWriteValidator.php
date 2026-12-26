<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query;
use Illuminate\Support\Facades\DB;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\MethodReceiverReader;
use Tests\Architecture\Validators\Models\ModelWriteScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Requires listeners to dispatch a command for changes to records.
 *
 * @extends CodeValidator<string>
 */
final readonly class ListenerRecordWriteValidator extends CodeValidator
{
    private const array DATABASE_TYPES = [
        Model::class, Builder::class, Query\Builder::class, Relation::class, ConnectionInterface::class, DB::class,
    ];

    private const array WRITES = [
        'saveOrFail', 'updateOrFail', 'deleteOrFail', 'destroy', 'statement', 'affectingStatement', 'unprepared',
    ];

    #[Override]
    public function key(): string
    {
        return 'listener-record-write';
    }

    #[Override]
    public function message(): string
    {
        return 'Have the listener dispatch its domain command and let that command change the records.';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (! str_contains($name, '\\Listeners\\')) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                array_push($findings, ...self::writesIn($file, $name, $method));
            }
        }

        return $findings;
    }

    /**
     * The record writes made in the listener's method.
     *
     * @return list<string>
     */
    private static function writesIn(ParsedFile $file, string $class, ClassMethod $method): array
    {
        $receivers = MethodReceiverReader::of($class, false, $method);
        $findings = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expr\CallLike::class) as $call) {
            if (self::writesRecords($call, $receivers)) {
                $findings[] = "{$file->path}:{$call->getStartLine()} {$method->name} writes records";
            }
        }

        return $findings;
    }

    /**
     * Whether the call writes through a model, query or database connection.
     */
    private static function writesRecords(Expr\CallLike $call, MethodReceiverReader $receivers): bool
    {
        if (! $call instanceof Expr\MethodCall && ! $call instanceof Expr\NullsafeMethodCall
            && ! $call instanceof Expr\StaticCall) {
            return false;
        }

        if (! $call->name instanceof Identifier || $call->isPartialFunctionApplication()) {
            return false;
        }

        $name = $call->name->toString();

        if (! ModelWriteScan::isWrite($name) && ! in_array($name, self::WRITES, true)) {
            return false;
        }

        $receiver = $call instanceof Expr\StaticCall ? $call : $call->var;
        $type = $receivers->receiverOf($receiver)->class;

        return $type !== null && array_any(self::DATABASE_TYPES, ParsedFile::matchesType($type, ?));
    }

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
                $path = 'tests/Fixtures/ListenerRecordWrites/RemoveShelf.php';

                return [new FixtureCase(
                    'writes on a model, a model query and a database query are found',
                    [$path],
                    [
                        "{$path}:16 handle writes records",
                        "{$path}:20 handle writes records",
                        "{$path}:21 handle writes records",
                    ],
                )];
            }
        };
    }
}
