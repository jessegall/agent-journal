<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Support\Files\Exceptions\RootFolderUnavailable;
use Illuminate\Contracts\Encryption\DecryptException;
use JsonException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use TypeError;

/** @extends ArchitectureValidator<string> */
final readonly class SwallowedFailureScan extends ArchitectureValidator
{
    private const array INPUT_FAILURES = [JsonException::class, DecryptException::class, CannotCreateData::class, TypeError::class];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'swallowed-failures-1';
    }

    public function collect(ParsedFile $file): array
    {
        if (stripos($file->code, 'catch') === false) {
            return [];
        }

        $findings = [];
        $catches = NodeIndex::findInstanceOf($file->statements, Stmt\Catch_::class);

        foreach ($catches as $catch) {
            if (self::dropsFailure($catch) && ! self::guardsInput($catch)) {
                $findings[] = "{$file->path}:{$catch->getStartLine()} turns a failure into absence";
            }
        }

        return $findings;
    }

    private static function dropsFailure(Stmt\Catch_ $catch): bool
    {
        if ($catch->stmts === []) {
            return true;
        }

        if (count($catch->stmts) !== 1) {
            return false;
        }

        $statement = $catch->stmts[0];

        return $statement instanceof Stmt\Continue_ || $statement instanceof Stmt\Break_
            || ($statement instanceof Stmt\Return_ && self::isDefault($statement->expr));
    }

    private static function isDefault(Expr|null $expression = null): bool
    {
        return match (true) {
            $expression === null => true,
            $expression instanceof Scalar\String_ => $expression->value === '',
            $expression instanceof Scalar\Int_ => $expression->value === 0,
            $expression instanceof Scalar\Float_ => $expression->value === 0.0,
            $expression instanceof Expr\Array_ => $expression->items === [],
            $expression instanceof Expr\ConstFetch => in_array($expression->name->toLowerString(), ['null', 'true', 'false'], true),
            $expression instanceof Expr\New_ => $expression->args === [],
            $expression instanceof Expr\StaticCall => self::isDefaultFactory($expression),
            default => false,
        };
    }

    private static function isDefaultFactory(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->name instanceof Identifier
            && (in_array($call->name->toLowerString(), ['empty', 'none', 'headeronly', 'first'], true)
                || (in_array($call->class->getLast(), ['None', 'Optional'], true) && $call->name->toString() === 'create'));
    }

    private static function guardsInput(Stmt\Catch_ $catch): bool
    {
        $attempt = $catch->getAttribute('parent');

        if (! $attempt instanceof Stmt\TryCatch || $catch->var === null || $catch->stmts === []) {
            return false;
        }

        $types = array_map(fn (Name $type) => $type->toString(), $catch->types);

        if ($types === [RootFolderUnavailable::class]) {
            return NodeIndex::findFirst($attempt->stmts, self::readsDiskSpace(...)) !== null;
        }

        return in_array(JsonException::class, $types, true) && array_diff($types, self::INPUT_FAILURES) === []
            && NodeIndex::findFirst($attempt->stmts, self::decodesJson(...)) !== null;
    }

    private static function readsDiskSpace(Node $node): bool
    {
        return $node instanceof Expr\MethodCall && $node->name instanceof Identifier && $node->name->toString() === 'freeSpace';
    }

    private static function decodesJson(Node $node): bool
    {
        return $node instanceof Expr\FuncCall && $node->name instanceof Name && $node->name->toLowerString() === 'json_decode';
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
                return [new FixtureCase('empty catches skips and defaults are distinct from invalid input', ['tests/Deprecated/Fixtures/Architecture/SwallowedFailures/ReadRecord.php'], ['tests/Deprecated/Fixtures/Architecture/SwallowedFailures/ReadRecord.php:16 turns a failure into absence', 'tests/Deprecated/Fixtures/Architecture/SwallowedFailures/ReadRecord.php:24 turns a failure into absence', 'tests/Deprecated/Fixtures/Architecture/SwallowedFailures/ReadRecord.php:34 turns a failure into absence'])];
            }
        };
    }
}
