<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Bus\Contracts\Pipe;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Finds a pipe whose handle only hands its value to a service injected into it and returns the answer: the file is its
 * finding.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ForwardingPipeScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'forwarding-pipes-1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::forwards($file) ? [$file->path] : [];
    }

    private static function forwards(ParsedFile $file): bool
    {
        $pipe = NodeIndex::findFirst($file->statements, fn (Node $node) => $node instanceof Class_
            && array_any($node->implements, fn (Node\Name $name) => $name->toString() === Pipe::class));

        // An abstract pipe, such as PipelineAdapter, is the one kind that runs a pipeline for its subclasses.
        if (! $pipe instanceof Class_ || $pipe->isAbstract()) {
            return false;
        }

        $services = self::injectedNames($pipe);
        $handle = $pipe->getMethod('handle');

        if ($services === [] || $handle === null || $handle->stmts === null || count($handle->stmts) > 2) {
            return false;
        }

        $calls = array_filter($handle->stmts, fn (Node $statement) => self::callsService($statement, $services));
        $rest = array_filter($handle->stmts, fn (Node $statement) => ! self::callsService($statement, $services));

        return $calls !== [] && array_all($rest, fn (Node $statement) => $statement instanceof Return_
            && $statement->expr instanceof Variable);
    }

    /**
     * @return list<string>
     */
    private static function injectedNames(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');

        if (! $constructor instanceof ClassMethod) {
            return [];
        }

        $names = [];

        foreach ($constructor->params as $parameter) {
            if ($parameter->flags !== 0 && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * @param  list<string>  $services
     */
    private static function callsService(Node $statement, array $services): bool
    {
        $call = match (true) {
            $statement instanceof Return_, $statement instanceof Expression => $statement->expr,
            default => null,
        };

        // A call handed the pipe's own work as a closure, such as a holder's within(), runs that work: it forwards nothing.
        return $call instanceof MethodCall
            && ! array_any($call->getArgs(), fn (Node\Arg $argument) => $argument->value instanceof Node\Expr\Closure
                || $argument->value instanceof Node\Expr\ArrowFunction)
            && $call->var instanceof PropertyFetch
            && $call->var->var instanceof Variable
            && $call->var->var->name === 'this'
            && $call->var->name instanceof Identifier
            && in_array($call->var->name->toString(), $services, true);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a pipe that only forwards is caught', ['tests/Deprecated/Fixtures/Architecture/Pipes/ForwardingPipe.php'], ['tests/Deprecated/Fixtures/Architecture/Pipes/ForwardingPipe.php'])];
            }
        };
    }
}
