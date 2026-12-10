<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * An HTTP class other than a resolver or a loader that asks a service for a value with something read from the request
 * or the route, such as an id, and uses what comes back: that lookup is a resolver, which reads the request itself.
 * A service called for a job, whose answer is not used, passes, and so does a command the request builds (command()).
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class HttpServiceQueryScan extends ArchitectureValidator
{
    /**
     * Where the classes a service may not be are: the HTTP layer's own pieces, the framework and the command bus.
     */
    private const string NO_SERVICE
        = '#(^|\\\\)Http\\\\|^Illuminate\\\\|^Inertia\\\\|^Spatie\\\\|Bus\\b|\\\\Models\\\\#';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'http-service-queries-3';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/') || str_contains($file->path, '/Http/Loaders/')) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::isResolver($class)) {
                continue;
            }

            $types = self::dependencyTypesOf($class);
            $requests = array_keys(array_filter($types, self::isRequestType(...)));
            $services = array_keys(array_filter($types, self::isServiceType(...)));
            $statementCalls = array_map(spl_object_id(...), self::statementCallsOf($class));

            foreach (NodeIndex::findInstanceOf($class->stmts, MethodCall::class) as $call) {
                $isUsed = ! in_array(spl_object_id($call), $statementCalls, true);
                $service = self::receiverName($call->var);

                if ($isUsed && in_array($service, $services, true) && self::passesARequestValue($call, $requests)) {
                    $type = $types[$service];
                    $fault = "asks {$type} for a value read from the request: read it in a resolver";
                    $results[] = ['line' => $call->getStartLine(), 'fault' => $fault];
                }
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, StaticCall::class) as $read) {
                if (self::isModelRead($read) && self::passesARequestValue($read, $requests)) {
                    $model = $read->class instanceof Name ? $read->class->getLast() : '';
                    $fault = "reads {$model} with a value read from the request: read it in a resolver";
                    $results[] = ['line' => $read->getStartLine(), 'fault' => $fault];
                }
            }
        }

        return $results;
    }

    /**
     * Whether a static call asks a model for its rows, such as Agent::findRequired($id).
     */
    private static function isModelRead(StaticCall $call): bool
    {
        return $call->class instanceof Name && str_contains($call->class->toString(), '\\Models\\');
    }

    private static function isResolver(Class_ $class): bool
    {
        return str_ends_with((string) $class->extends?->getLast(), 'Resolver') || str_ends_with((string) $class->name, 'Resolver');
    }

    /**
     * The class type of every property and parameter the class holds, by its name.
     *
     * @return array<string, string>
     */
    private static function dependencyTypesOf(Class_ $class): array
    {
        $types = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, Param::class) as $parameter) {
            if ($parameter->type instanceof Name && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $types[$parameter->var->name] = $parameter->type->toString();
            }
        }

        foreach (NodeIndex::findInstanceOf($class->stmts, Property::class) as $property) {
            if ($property->type instanceof Name) {
                $types[$property->props[0]->name->toString()] = $property->type->toString();
            }
        }

        return $types;
    }

    private static function isRequestType(string $type): bool
    {
        return str_ends_with($type, 'Request');
    }

    private static function isServiceType(string $type): bool
    {
        return ! self::isRequestType($type) && self::regexMatch(self::NO_SERVICE, $type) !== 1;
    }

    /**
     * The calls that are a statement of their own, whose answer nothing uses.
     *
     * @return list<Expr>
     */
    private static function statementCallsOf(Class_ $class): array
    {
        $statements = NodeIndex::findInstanceOf($class->stmts, Expression::class);

        return array_map(fn (Expression $statement): Expr => $statement->expr, $statements);
    }

    /**
     * The name a call is made on: a property of the class or a variable.
     */
    private static function receiverName(Expr $receiver): string
    {
        $isDeclaredProperty = $receiver instanceof PropertyFetch && $receiver->var instanceof Variable
            && $receiver->var->name === 'this';

        if ($isDeclaredProperty && $receiver->name instanceof Identifier) {
            return $receiver->name->toString();
        }

        return $receiver instanceof Variable && is_string($receiver->name) ? $receiver->name : '';
    }

    /**
     * Whether an argument of the call reads the request, outside a command or value the call is given whole.
     *
     * @param  list<string>  $requests
     */
    private static function passesARequestValue(MethodCall|StaticCall $call, array $requests): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            $builtWhole = NodeIndex::findInstanceOf($argument->value, New_::class) !== [];

            if (self::readsTheRequest($argument->value, $requests) && ! $builtWhole) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a value calls a method of the request anywhere inside it.
     *
     * @param  list<string>  $requests
     */
    private static function readsTheRequest(Expr $value, array $requests): bool
    {
        foreach (NodeIndex::findInstanceOf($value, MethodCall::class) as $call) {
            $buildsCommand = $call->name instanceof Identifier && $call->name->toString() === 'command';

            if (! $buildsCommand && in_array(self::receiverName($call->var), $requests, true)) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * An HTTP class other than a resolver never asks a service for a value with something it read from the request: that
     * lookup is a resolver.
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
                return [new FixtureCase('a used query is listed and a job a command and a resolver are not', ['tests/Deprecated/Fixtures/HttpServiceQueries', 'tests/Deprecated/Fixtures/HttpServiceQueries/Http/Controllers/NoteController.php'], [['line' => 27, 'fault' => 'asks App\Notes\NoteCatalogue for a value read from the request: read it in a resolver'], ['line' => 32, 'fault' => 'reads Note with a value read from the request: read it in a resolver']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_http_class_but_a_resolver_queries_a_service_with_a_request_value(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Move the lookup into a resolver: ');
            }

            public function test_a_used_query_is_listed_and_a_job_a_command_and_a_resolver_are_not(): void
            {
                $faults = $this->faultsIn([base_path('tests/Deprecated/Fixtures/HttpServiceQueries')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Deprecated/Fixtures/HttpServiceQueries/Http/Controllers/NoteController.php:27',
                    'tests/Deprecated/Fixtures/HttpServiceQueries/Http/Controllers/NoteController.php:32',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(HttpServiceQueryScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
