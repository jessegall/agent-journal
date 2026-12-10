<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * @extends ArchitectureValidator<array{line: int, function: string, method: string}>
 */
final readonly class CollectionArrayScan extends ArchitectureValidator
{
    private const array ARRAY_CONVERSIONS = ['all', 'toArray'];

    private const array COLLECTION_METHODS = [
        'array_column' => 'pluck',
        'array_filter' => 'filter',
        'array_keys' => 'keys',
        'array_map' => 'map',
        'array_reduce' => 'reduce',
        'array_reverse' => 'reverse',
        'array_slice' => 'slice',
        'array_unique' => 'unique',
        'array_values' => 'values',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'collection-arrays';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FunctionLike::class) as $function) {
            $collections = [];
            $arrays = [];
            $findings = [...$findings, ...self::findIn($function->getStmts() ?? [], $collections, $arrays)];
        }

        return $findings;
    }

    /**
     * @param  Node[]  $nodes
     * @param  array<string, bool>  $collections
     * @param  array<string, bool>  $arrays
     * @return list<array{line: int, function: string, method: string}>
     */
    private static function findIn(array $nodes, array &$collections, array &$arrays): array
    {
        $findings = [];

        foreach ($nodes as $node) {
            if ($node instanceof FunctionLike) {
                continue;
            }

            foreach ($node->getSubNodeNames() as $name) {
                $child = $node->{$name};
                $children = array_filter(is_array($child) ? $child : [$child], fn (mixed $value) => $value instanceof Node);
                $findings = [...$findings, ...self::findIn($children, $collections, $arrays)];
            }

            if ($node instanceof Assign && $node->var instanceof Variable && is_string($node->var->name)) {
                $resolved = self::isResolvedCollection($node->expr, $collections);
                $arrays[$node->var->name] = self::isConverted($node->expr, $collections, $arrays);
                $collections[$node->var->name] = $resolved;
            }

            if (! $node instanceof FuncCall || ! $node->name instanceof Name || $node->isFirstClassCallable()) {
                continue;
            }

            $function = $node->name->toLowerString();

            if (! str_starts_with($function, 'array_')) {
                continue;
            }

            foreach ($node->getArgs() as $argument) {
                if (self::isConverted($argument->value, $collections, $arrays)) {
                    $method = self::COLLECTION_METHODS[$function] ?? 'the equivalent Collection method';
                    $findings[] = ['line' => $node->getStartLine(), 'function' => $function, 'method' => $method];
                    break;
                }
            }
        }

        return $findings;
    }

    /**
     * @param  array<string, bool>  $collections
     * @param  array<string, bool>  $arrays
     */
    private static function isConverted(Expr $expression, array $collections, array $arrays): bool
    {
        if ($expression instanceof Variable && is_string($expression->name)) {
            return $arrays[$expression->name] ?? false;
        }

        return $expression instanceof MethodCall && $expression->name instanceof Identifier
            && in_array($expression->name->toString(), self::ARRAY_CONVERSIONS, true)
            && self::isResolvedCollection($expression->var, $collections);
    }

    /** @param array<string, bool> $collections */
    private static function isResolvedCollection(Expr $expression, array $collections): bool
    {
        if ($expression instanceof Variable && is_string($expression->name)) {
            return $collections[$expression->name] ?? false;
        }

        if (! $expression instanceof MethodCall || ! $expression->name instanceof Identifier) {
            return false;
        }

        $name = $expression->name->toString();

        if ($name === 'resolve') {
            $builder = $expression->var;

            return ($builder instanceof MethodCall || $builder instanceof Expr\StaticCall)
                && $builder->name instanceof Identifier
                && self::regexMatch('/^(many|all|collection)/', $builder->name->toString()) === 1;
        }

        return ! in_array($name, self::ARRAY_CONVERSIONS, true) && self::isResolvedCollection($expression->var, $collections);
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('array functions are found on direct and assigned collection conversions', ['tests/Deprecated/Fixtures/CollectionArrays/CollectionExample.php'], [['line' => 13, 'function' => 'array_filter', 'method' => 'filter'], ['line' => 14, 'function' => 'array_values', 'method' => 'values']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It scans PHP source for array functions that consume resolved collections.')]
            public function test_collection_operations_use_collection_methods(): void
            {
                $paths = [app_path(), ...DomainFileReader::domainCode()];
                $findings = ArchitectureTester::findingsInFolders(CollectionArrayScan::class, $paths);

                $messages = [];

                foreach ($findings as $path => $calls) {
                    foreach ($calls as $call) {
                        $messages[] = "{$path}:{$call['line']} {$call['function']} uses a resolved Collection as an array. Use {$call['method']}.";
                    }
                }

                $this->assertNoResults($messages);
            }

            public function test_array_functions_are_found_on_direct_and_assigned_collection_conversions(): void
            {
                $fixture = base_path('tests/Deprecated/Fixtures/CollectionArrays/CollectionExample.php');
                $findings = ArchitectureTester::findings(CollectionArrayScan::class, [$fixture]);

                $this->assertSame([
                    ['line' => 13, 'function' => 'array_filter', 'method' => 'filter'],
                    ['line' => 14, 'function' => 'array_values', 'method' => 'values'],
                ], $findings);
            }
        };
    }
}
