<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Continue_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Finds loops that skip registered class names based on a type check.
 *
 * @extends ArchitectureValidator<array{line: int}>
 */
final readonly class ReadTimeTypeTestScan extends ArchitectureValidator
{
    private const array TYPE_VALIDATIONS = ['is_subclass_of', 'is_a'];

    public function key(): string
    {
        return 'read-time-type-check-3';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Foreach_::class) as $loop) {
            $first = $loop->stmts[0] ?? null;

            $entry = $loop->valueVar;

            if ($first instanceof If_ && $entry instanceof Variable && self::skipsOnType($first, $entry)) {
                $results[] = ['line' => $first->getStartLine()];
            }
        }

        return $results;
    }

    private static function skipsOnType(If_ $validation, Variable $entry): bool
    {
        $skips = count($validation->stmts) === 1 && $validation->stmts[0] instanceof Continue_;
        $condition = $validation->cond instanceof BooleanNot ? $validation->cond->expr : $validation->cond;

        return $skips && self::validatesTypeOf($condition, $entry);
    }

    private static function validatesTypeOf(Node $condition, Variable $entry): bool
    {
        if (! $condition instanceof FuncCall && ! $condition instanceof StaticCall) {
            return false;
        }

        $checked = $condition->args[0]->value ?? null;

        return $checked instanceof Variable && $checked->name === $entry->name && self::isTypeValidation($condition);
    }

    private static function isTypeValidation(FuncCall|StaticCall $condition): bool
    {
        if ($condition instanceof FuncCall) {
            return $condition->name instanceof Node\Name
                && in_array($condition->name->toString(), self::TYPE_VALIDATIONS, true);
        }

        return $condition->class instanceof Node\Name
            && $condition->class->toString() === Reflector::class
            && $condition->name instanceof Node\Identifier
            && in_array($condition->name->toString(), ['extendsType', 'matchesType'], true);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a loop that skips class names of the wrong type is listed and one that skips on a value or an object is not', ['tests/Fixtures/RegisteredTypesChecked/TabReader.php', 'tests/Fixtures/RegisteredTypesChecked'], [['line' => 20]])];
    }
}
