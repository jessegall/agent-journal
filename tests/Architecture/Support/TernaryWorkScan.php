<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Ternary;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The ternaries of a file that do work in a branch: a branch holds a call with arguments, such as a query chain, while
 * the other is a plain value such as null or does work of its own. A ternary between plain values or simple reads
 * passes.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class TernaryWorkScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'ternary-work-2';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Ternary::class) as $ternary) {
            if ($ternary->if === null) {
                continue;
            }

            $doesIfWork = self::holdsCallWithArguments($ternary->if);
            $doesElseWork = self::holdsCallWithArguments($ternary->else);

            if ($doesIfWork || $doesElseWork) {
                $results[] = [
                    'line' => $ternary->getStartLine(),
                    'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                ];
            }
        }

        return $results;
    }

    /**
     * Whether the value holds a call with arguments anywhere inside it; a closure's body is its own work.
     */
    private static function holdsCallWithArguments(Expr $value): bool
    {
        if ($value instanceof Expr\Closure || $value instanceof Expr\ArrowFunction) {
            return false;
        }

        if ($value instanceof CallLike && ! $value->isFirstClassCallable() && $value->getArgs() !== []) {
            return true;
        }

        foreach ($value->getSubNodeNames() as $name) {
            foreach (is_array($value->{$name}) ? $value->{$name} : [$value->{$name}] as $child) {
                $inner = $child instanceof Node\Arg || $child instanceof Node\ArrayItem ? $child->value : $child;

                if ($inner instanceof Expr && self::holdsCallWithArguments($inner)) {
                    return true;
                }
            }
        }

        return false;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no ternary does work in a branch', ['tests/Fixtures/TernaryWork'], [['line' => 16, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'], ['line' => 21, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'], ['line' => 35, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early']]), new FixtureCase('a ternary with a call in one branch is listed and plain ones and a named method are not', ['tests/Fixtures/TernaryWork'], [['line' => 16, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'], ['line' => 21, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'], ['line' => 35, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early']]), new FixtureCase('the tool leaves the ternary whose value type the tree cannot tell', ['tests/Fixtures/TernaryWork'], [['line' => 16, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'], ['line' => 21, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'], ['line' => 35, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early']])];
    }
}
