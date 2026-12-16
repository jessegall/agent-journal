<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Illuminate\Contracts\Encryption\DecryptException;
use JsonException;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use TypeError;

/** @extends CodeValidator<string> */
final readonly class SwallowedFailureScan extends CodeValidator
{
    /**
     * The input failures.
     */
    private const array INPUT_FAILURES = [
        JsonException::class,
        DecryptException::class,
        CannotCreateData::class,
        TypeError::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'swallowed-failures-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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

    /**
     * @param  Stmt\Catch_  $catch
     * @return bool
     */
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

    /**
     * @param  Expr|null  $expression
     * @return bool
     */
    private static function isDefault(Expr|null $expression = null): bool
    {
        return match (true) {
            $expression === null => true,
            $expression instanceof Scalar\String_ => $expression->value === '',
            $expression instanceof Scalar\Int_ => $expression->value === 0,
            $expression instanceof Scalar\Float_ => $expression->value === 0.0,
            $expression instanceof Expr\Array_ => $expression->items === [],
            $expression instanceof Expr\ConstFetch => in_array($expression->name->toLowerString(), [
                'null',
                'true',
                'false',
            ], true),
            $expression instanceof Expr\New_ => $expression->args === [],
            $expression instanceof Expr\StaticCall => self::isDefaultFactory($expression),
            default => false,
        };
    }

    /**
     * @param  Expr\StaticCall  $call
     * @return bool
     */
    private static function isDefaultFactory(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->name instanceof Identifier
            && (in_array($call->name->toLowerString(), ['empty', 'none', 'headeronly', 'first'], true)
                || (in_array($call->class->getLast(), [
                    'None',
                    'Optional',
                ], true) && $call->name->toString() === 'create'));
    }

    /**
     * @param  Stmt\Catch_  $catch
     * @return bool
     */
    private static function guardsInput(Stmt\Catch_ $catch): bool
    {
        $attempt = $catch->getAttribute('parent');

        if (! $attempt instanceof Stmt\TryCatch || $catch->var === null || $catch->stmts === []) {
            return false;
        }

        $types = array_map(fn (Name $type) => $type->toString(), $catch->types);

        return in_array(JsonException::class, $types, true) && array_diff($types, self::INPUT_FAILURES) === []
            && NodeIndex::findFirst($attempt->stmts, self::decodesJson(...)) !== null;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function decodesJson(Node $node): bool
    {
        return $node instanceof Expr\FuncCall && $node->name instanceof Name && $node->name->toLowerString() === 'json_decode';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('empty catches skips and defaults are distinct from invalid input', ['tests/Fixtures/Architecture/SwallowedFailures/ReadRecord.php'], [
                        'tests/Fixtures/Architecture/SwallowedFailures/ReadRecord.php:16 turns a failure into absence',
                        'tests/Fixtures/Architecture/SwallowedFailures/ReadRecord.php:24 turns a failure into absence',
                        'tests/Fixtures/Architecture/SwallowedFailures/ReadRecord.php:34 turns a failure into absence',
                    ]),
                ];
            }
        };
    }
}
