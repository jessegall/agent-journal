<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Switch_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The fixed values code compares a value with: the string or class constant on a side of ==, ===, != or !==, a switch
 * case, a match arm and an in_array list, and the class of an instanceof. A string is found by its text, a class by its
 * full name, each with its line, for a test to judge which of them name a driver.
 *
 * @extends ArchitectureValidator<array{line: int, value: string}>
 */
final readonly class ComparedValueScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'compared-values-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::find($file->statements, fn (Node $node) => true) as $node) {
            foreach (self::comparedIn($node) as $compared) {
                $value = self::valueOf($compared);

                if ($value !== null) {
                    $found[] = ['line' => $compared->getStartLine(), 'value' => $value];
                }
            }
        }

        return $found;
    }

    /**
     * The operands the node compares against.
     *
     * @return list<Node>
     */
    private static function comparedIn(Node $node): array
    {
        return match (true) {
            $node instanceof Identical, $node instanceof NotIdentical,
            $node instanceof Equal, $node instanceof NotEqual => [$node->left, $node->right],
            $node instanceof Instanceof_ => [$node->class],
            $node instanceof Switch_ => array_values(array_filter(array_map(fn (Node\Stmt\Case_ $case) => $case->cond, $node->cases))),
            $node instanceof Match_ => array_merge(...array_map(fn (Node\MatchArm $arm) => $arm->conds ?? [], $node->arms)),
            $node instanceof FuncCall && $node->name instanceof Name && $node->name->toLowerString() === 'in_array' => self::listedIn($node),
            default => [],
        };
    }

    /**
     * @return list<Node>
     */
    private static function listedIn(FuncCall $call): array
    {
        $list = $call->args[1] ?? null;

        if (! $list instanceof Arg || ! $list->value instanceof Array_) {
            return [];
        }

        return array_values(array_map(fn (ArrayItem $item) => $item->value, $list->value->items));
    }

    private static function valueOf(Node $operand): string|null
    {
        return match (true) {
            $operand instanceof String_ => $operand->value,
            $operand instanceof ClassConstFetch && $operand->class instanceof Name => $operand->class->toString(),
            $operand instanceof Name => $operand->toString(),
            default => null,
        };
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no code validations which driver it runs on', ['tests/Fixtures/DriverChecks'], [['line' => 18, 'value' => 'Claude Code'], ['line' => 24, 'value' => 'codex'], ['line' => 31, 'value' => 'App\Drivers\Claude\ClaudeDriver']]), new FixtureCase('a validation by label key or class is found and matching two records passes', ['tests/Fixtures/DriverChecks'], [['line' => 18, 'value' => 'Claude Code'], ['line' => 24, 'value' => 'codex'], ['line' => 31, 'value' => 'App\Drivers\Claude\ClaudeDriver']])];
    }
}
